import { Wunderbaum } from 'wunderbaum';

/**
 * The sidebar tree on Wunderbaum (Includes/FrontdeskSidebarTree, docs/sidebar-tree.md),
 * a bundle of its own (frontdesk-tree.js) that only pages with such a tree load.
 *
 * A click opens a node's link. Editable trees add drag and drop (POST <link>/move:
 * ParentID, Position, BaseVersion), renaming with F2 or a double click (POST
 * <link>/rename: Title, BaseVersion) and a context menu with the app's actions;
 * each answers JSON with the node's new `version` and `link`, or an `error`.
 * The server checks permissions. The plain list in the markup is the fallback
 * without JavaScript.
 *
 * Context menu actions (FrontdeskSidebarTree::withAction()):
 *   open:   the node's link
 *   rename: edit the title in place
 *   link:   <link>/<action>
 *   event:  dispatches "fdk-tree:action" on the tree ({node, action, url, x, y,
 *           update}); unless a listener calls preventDefault(), the url opens like
 *           a link (e.g. an app's own modal for "new child"). update({icon,
 *           version, title}) changes the row after the app saved something.
 *           With `icon`, a right click on the row's icon runs the action directly
 *           (e.g. an icon picker).
 *   post:   POST <link>/<action> (BaseVersion), after `confirm` if set; with `remove`
 *           the node goes from the tree, or the page goes to the answer's `redirect`
 *           when the current node is in that subtree; otherwise the page reloads.
 */

const ICONS = {
    expanderExpanded: 'fdk-wb-chevron fdk-wb-chevron-down',
    expanderCollapsed: 'fdk-wb-chevron',
    expanderLazy: 'fdk-wb-chevron',
    loading: 'fdk-wb-chevron',
    error: 'fdk-wb-none',
    noData: 'fdk-wb-none',
    doc: 'fdk-wb-none',
    folder: 'fdk-wb-none',
    folderOpen: 'fdk-wb-none',
    folderLazy: 'fdk-wb-none',
};

const ROW_HEIGHT = 30;

function toast(message) {
    if (typeof window.fdkToast === 'function') {
        window.fdkToast(message, null, 'error');
        return;
    }
    window.alert(message);
}

async function post(url, data, securityID, labels) {
    const body = new FormData();
    Object.entries({ ...data, SecurityID: securityID }).forEach(([key, value]) => body.append(key, value ?? ''));
    const response = await fetch(url, {
        method: 'POST',
        body,
        headers: { Accept: 'application/json', 'X-SecurityID': securityID },
        credentials: 'same-origin',
    });
    let json = {};
    try {
        json = await response.json();
    } catch (error) {
        // Not JSON: an error page (403, expired session).
    }
    if (!response.ok) {
        throw new Error(json.error || (response.status === 403 ? labels.forbidden : labels.failed));
    }
    return json;
}

const actionUrl = (node, name) => `${String(node.data.link).replace(/\/$/, '')}/${name}`;

function initTree(container) {
    if (container.dataset.fdkTreeReady) {
        return;
    }
    container.dataset.fdkTreeReady = '1';
    let config = {};
    try {
        config = JSON.parse(container.querySelector('[data-fdk-tree-config]')?.textContent || '{}');
    } catch (error) {
        console.error('fdk tree: invalid config', error);
        return;
    }
    const labels = config.labels || {};
    const editable = Boolean(config.editable);
    const rootID = String(config.rootId || '0');
    const securityID = config.securityId || '';
    const actions = Array.isArray(config.actions) ? config.actions : [];

    const element = document.createElement('div');
    element.className = 'fdk-wunderbaum wb-alternate-off';
    container.querySelector('[data-fdk-tree-fallback]')?.remove();
    container.prepend(element);

    let menu = null;
    const closeMenu = () => {
        menu?.remove();
        menu = null;
    };

    const tree = new Wunderbaum({
        element,
        source: config.source || [],
        header: false,
        iconMap: ICONS,
        icon: false,
        strings: {
            loading: labels.loading,
            loadError: labels.loadError,
            noData: labels.noData,
            breadcrumbDelimiter: ' › ',
            queryResult: labels.queryResult,
            noMatch: labels.noMatch,
            matchIndex: labels.matchIndex,
        },
        rowHeightPx: ROW_HEIGHT,
        quicksearch: true,
        scrollIntoViewOnExpandClick: false,
        // As tall as its visible rows: the sidebar scrolls, not the tree, and what
        // follows (e.g. "New page") sits right below it.
        update: (e) => {
            const height = `${Math.max(1, e.tree.treeRowCount) * ROW_HEIGHT + 4}px`;
            if (element.style.height !== height) {
                element.style.height = height;
            }
        },
        init: (e) => {
            const current = e.tree.findFirst((node) => node.data.current);
            if (current) {
                current.setActive(true, { noEvents: true });
            }
        },
        click: (e) => {
            closeMenu();
            // The expander toggles; anywhere else on the row opens the link.
            const region = e.info?.region;
            if (!e.node || region === 'expander' || e.event.detail > 1 || e.node.isEditingTitle()) {
                return;
            }
            window.location.href = e.node.data.link;
            return false;
        },
        dblclick: (e) => {
            if (editable && e.info?.region === 'title') {
                e.node.startEditTitle();
            }
            return false;
        },
        keydown: (e) => {
            const key = e.eventName;
            if (key === 'Enter' && e.node && !e.node.isEditingTitle()) {
                window.location.href = e.node.data.link;
                return false;
            }
            if (key === 'ContextMenu' || key === 'Shift+F10') {
                openMenu(e.node, e.node?.getColElem?.(0) || e.tree.element);
                return false;
            }
        },
        edit: {
            trigger: editable ? ['F2', 'macEnter'] : [],
            select: true,
            trim: true,
            minlength: 1,
            apply: async (e) => {
                const title = e.newValue;
                if (title === e.oldValue) {
                    return;
                }
                try {
                    const result = await post(actionUrl(e.node, 'rename'), { Title: title, BaseVersion: e.node.data.version }, securityID, labels);
                    e.node.data.version = result.version;
                    if (result.link) {
                        e.node.data.link = result.link;
                        if (e.node.data.current && result.link !== window.location.pathname) {
                            window.history.replaceState(null, '', result.link);
                        }
                    }
                } catch (error) {
                    toast(error.message);
                    return false;
                }
            },
        },
        dnd: {
            effectAllowed: 'move',
            dropEffectDefault: 'move',
            guessDropEffect: false,
            preventRecursion: true,
            preventVoidMoves: true,
            serializeClipboardData: false,
            dragStart: () => editable,
            dragEnter: () => ['before', 'after', 'over'],
            drop: async (e) => {
                const moved = e.sourceNode;
                const target = e.node;
                const mode = e.suggestedDropMode;
                let parent;
                let position;
                if (mode === 'appendChild' || mode === 'prependChild') {
                    parent = target;
                    position = mode === 'prependChild' ? 0 : null;
                } else {
                    parent = target.parent?.isRootNode() ? null : target.parent;
                    const siblings = (target.parent?.children || []).filter((node) => node !== moved);
                    position = siblings.indexOf(target) + (mode === 'after' ? 1 : 0);
                }
                const parentID = parent ? parent.key : rootID;
                if (!parentID || parentID === '0') {
                    toast(labels.noDrop);
                    return;
                }
                try {
                    const result = await post(actionUrl(moved, 'move'), {
                        ParentID: parentID,
                        Position: position ?? '',
                        BaseVersion: moved.data.version,
                    }, securityID, labels);
                    moved.moveTo(target, mode);
                    moved.data.version = result.version;
                    if (result.link) {
                        moved.data.link = result.link;
                    }
                    parent?.setExpanded(true);
                } catch (error) {
                    toast(error.message);
                }
            },
        },
    });

    const update = (node, changes) => {
        if (changes.icon !== undefined) {
            node.setIcon(changes.icon ? `fdk-tree-icon fdk-tree-icon-${String(changes.icon).replace(/[^a-z0-9-]/g, '')}` : '');
        }
        if (changes.version !== undefined) {
            node.data.version = changes.version;
        }
        if (changes.title !== undefined) {
            node.setTitle(changes.title);
        }
    };

    const run = async (node, action, x = null, y = null) => {
        const url = action.action ? actionUrl(node, action.action) : node.data.link;
        switch (action.type) {
            case 'rename':
                node.startEditTitle();
                return;
            case 'event': {
                const event = new CustomEvent('fdk-tree:action', {
                    bubbles: true,
                    cancelable: true,
                    detail: {
                        node: { key: node.key, title: node.title, link: node.data.link, version: node.data.version },
                        action: action.action,
                        url,
                        x,
                        y,
                        update: (changes) => update(node, changes || {}),
                    },
                });
                if (container.dispatchEvent(event)) {
                    window.location.href = url;
                }
                return;
            }
            case 'post': {
                if (action.confirm && !window.confirm(String(action.confirm).replace('{title}', node.title))) {
                    return;
                }
                try {
                    const result = await post(url, { BaseVersion: node.data.version }, securityID, labels);
                    if (!action.remove) {
                        window.location.reload();
                    } else if (node.data.current || node.findFirst((child) => child.data.current)) {
                        window.location.href = result.redirect || '/';
                    } else {
                        node.remove();
                    }
                } catch (error) {
                    toast(error.message);
                }
                return;
            }
            default:
                window.location.href = url;
        }
    };

    const openMenu = (node, anchor, x = null, y = null) => {
        closeMenu();
        const items = actions.filter((action) => editable || !action.editable);
        if (!node || !items.length) {
            return;
        }
        menu = document.createElement('ul');
        menu.className = 'fdk-tree-menu menu menu-sm bg-base-100 border border-base-300 rounded-box shadow-lg w-56 p-1.5';
        menu.setAttribute('role', 'menu');
        items.forEach((action) => {
            const li = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('role', 'menuitem');
            button.textContent = action.title;
            if (action.danger) {
                button.classList.add('text-error');
            }
            button.addEventListener('click', () => {
                const box = menu.getBoundingClientRect();
                closeMenu();
                run(node, action, box.left, box.top);
            });
            li.append(button);
            menu.append(li);
        });
        menu.style.position = 'fixed';
        menu.style.zIndex = '60';
        document.body.append(menu);
        const rect = anchor.getBoundingClientRect();
        const box = menu.getBoundingClientRect();
        const left = x ?? rect.left + 24;
        const top = y ?? rect.bottom;
        menu.style.left = `${Math.min(left, window.innerWidth - box.width - 8)}px`;
        menu.style.top = `${Math.max(8, Math.min(top, window.innerHeight - box.height - 8))}px`;
        menu.querySelector('button')?.focus();
    };

    element.addEventListener('contextmenu', (event) => {
        const node = Wunderbaum.getNode(event);
        if (!node || !actions.length) {
            return;
        }
        event.preventDefault();
        const iconAction = editable && event.target.closest?.('.wb-icon') && actions.find((action) => action.icon);
        if (iconAction) {
            run(node, iconAction, event.clientX, event.clientY);
            return;
        }
        openMenu(node, event.target, event.clientX, event.clientY);
    });
    document.addEventListener('pointerdown', (event) => {
        if (menu && !menu.contains(event.target)) {
            closeMenu();
        }
    }, true);
    document.addEventListener('keydown', (event) => {
        if (menu && event.key === 'Escape') {
            closeMenu();
            tree.setFocus();
        }
    });
    return tree;
}

function initTrees(root = document) {
    const trees = root.querySelectorAll('[data-fdk-tree]:not([data-fdk-tree-ready])');
    trees.forEach(initTree);
    if (trees.length) {
        document.dispatchEvent(new CustomEvent('fdk-tree:ready'));
    }
}

window.fdkInitTrees = initTrees;
// The script sits right after its tree (Includes/FrontdeskSidebarTree, not deferred): the
// tree is drawn before the page is first shown, so a view transition never shows the list.
initTrees();
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initTrees());
}
document.addEventListener('htmx:afterSwap', (e) => initTrees(e.target || document));
