import Alpine from 'alpinejs';
import htmx from 'htmx.org';
import Chart from 'chart.js/auto';
import Treeselect from 'treeselectjs';
import {
    createIcons, Pencil, Trash2, ExternalLink, Github, KeyRound, Download, FileText, Printer, Minimize2, Maximize2,
    Phone, Mail, School, Calendar, CalendarDays, Bell, SquareCheck, Square, MessageSquare, MessageCircle, Users, User,
    AlarmClock, Pin, Reply, Undo2, Star, Paperclip, ListTodo, Inbox, Clock, Tag, Info, TriangleAlert, CircleCheck,
    StickyNote, Plus, Filter, House, Building2, GraduationCap, Plane, Euro, Handshake, Briefcase, Flag, Check, Search,
    LayoutGrid, Gamepad2, BarChart3, Radio, RefreshCw, Award, Languages, BookOpen, Trophy, Box, Layers, UserCircle,
    Settings, Circle, Ellipsis, ChevronsUpDown,
    UsersRound, List, Archive, Target, Columns3, WandSparkles, Repeat, Contrast, Pause,
    Wrench, LogOut, LogIn, Map as MapIcon, MapPin, Palette, Megaphone, LayoutTemplate,
    Send, Contact, ClipboardPen,
} from 'lucide';
import { initToasts, toast, toastSaved, toastsFromResponse } from './toasts.js';
import { initTheme, setTheme } from './theme.js';
import { fdkDateRange } from './daterange.js';
import { initPasswordGenerators } from './password.js';
import { initHotkeys, register as registerHotkey, list as listHotkeys, openHelp as openHotkeyHelp, setHotkeysEnabled } from './hotkeys.js';

window.Alpine = Alpine;
window.htmx = htmx;
window.Chart = Chart;
// Toasts for the app's own scripts (docs/toasts.md).
window.fdkToast = toast;
window.fdkToastSaved = toastSaved;
window.fdkToastsFromResponse = toastsFromResponse;
// Light/dark for the app's own scripts (docs/theme.md).
window.fdkSetTheme = setTheme;
// Keyboard shortcuts for the app's own scripts (docs/hotkeys.md).
window.fdkHotkeys = { register: registerHotkey, list: listHotkeys, help: openHotkeyHelp, setEnabled: setHotkeysEnabled };

htmx.config.defaultSwapStyle = 'innerHTML';

window.fdkDateRange = fdkDateRange;

window.fdkSearchable = () => ({
    open: false,
    value: '',
    selected: '',
    query: '',
    empty: '',
    options: [],
    init() {
        const ds = this.$el.dataset;
        this.value = ds.value || '';
        this.selected = ds.selected || '';
        this.empty = ds.empty || '';
        let opts = [];
        try {
            opts = JSON.parse(ds.options || '[]');
        } catch (e) {
            console.error('fdkSearchable: invalid options JSON', e);
        }
        this.options = [{ value: '', label: this.empty }, ...opts];
    },
    filtered() {
        const q = this.query.trim().toLowerCase();
        if (!q) return this.options;
        return this.options.filter(o => (o.label || '').toLowerCase().includes(q));
    },
    pick(opt) {
        this.value = opt.value;
        this.selected = opt.label;
        this.query = '';
        this.open = false;
        this.$nextTick(() => {
            this.$refs.hidden.dispatchEvent(new Event('change', { bubbles: true }));
        });
    },
});

// ─── Filter bar triggers ─────────────────────────────────────────────────────
// Text fields reload the list while typing (delayed "input"); their "change" on
// leaving the field must not reload it a second time, or a row checkbox clicked
// right then is replaced. The search box of a searchable dropdown never reloads
// (its hidden input fires "change" when an option is picked).

const fdkTypedFields = 'input[type=text], input[type=search], input:not([type]), textarea';

window.fdkFilterChange = (el) => !(el instanceof Element && (el.matches(fdkTypedFields) || el.closest('[data-fdk-no-submit]')));
window.fdkFilterInput = (el) => el instanceof Element && el.matches(fdkTypedFields) && !el.closest('.fdk-searchable, [data-fdk-no-submit]');

// Icons usable as data-lucide="<kebab-name>" (navigation, row actions, comment types).
// Projects add more by setting window.fdkExtraIcons (name => lucide icon node) before this bundle loads.
const fdkIcons = {
    Pencil, Trash2, ExternalLink, Github, KeyRound, Download, FileText, Printer, Minimize2, Maximize2,
    Phone, Mail, School, Calendar, CalendarDays, Bell, SquareCheck, Square, MessageSquare, MessageCircle, Users, User,
    AlarmClock, Pin, Reply, Undo2, Star, Paperclip, ListTodo, Inbox, Clock, Tag, Info, TriangleAlert, CircleCheck,
    StickyNote, Plus, Filter, House, Building2, GraduationCap, Plane, Euro, Handshake, Briefcase, Flag, Check, Search,
    // Sidebar/topbar/mobilebar icon mapping (overview/games, games, statistics, signals, rounds, achievements,
    // languages, wiki, players, leaderboards, playspace, playspaces, members, admin users, settings, project bullet).
    LayoutGrid, Gamepad2, BarChart3, Radio, RefreshCw, Award, Languages, BookOpen, Trophy, Box, Layers, UserCircle,
    Settings, Circle, Ellipsis, ChevronsUpDown,
    // Planning views (inbox, my work, someday, week, board, ask, ongoing, projects, waiting).
    UsersRound, List, Archive, Target, Columns3, WandSparkles, Repeat, Contrast, Pause,
    // The member menu in the sidebar's foot; "Log in" for visitors (FrontdeskShell guests).
    Wrench, LogOut, LogIn,
    // Maps (base maps, location maps, styles); Map imported as MapIcon, not to hide JavaScript's Map.
    Map: MapIcon, MapPin, Palette,
    // Campaigns and templates; mailings, contacts and sign-up forms.
    Megaphone, LayoutTemplate, Send, Contact, ClipboardPen,
    ...(window.fdkExtraIcons || {}),
};
window.fdkIcons = fdkIcons;
// Draws [data-lucide] icons added by the app's own scripts (htmx swaps do it themselves).
window.fdkCreateIcons = () => createIcons({ icons: fdkIcons });

// ─── Checkbox tree ([data-fdk-checkbox-tree]) ────────────────────────────────
// Hierarchical, independent-node checkbox tree rendered by treeselectjs.
// Options come from an embedded JSON script block; the selection is written
// back to a hidden input as a JSON array of IDs.

const fdkSvg = (body, cls, width) => `<svg class="${cls} shrink-0" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="${width}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${body}</svg>`;
// Same drawings as Includes/ClearIcon and Includes/Chevron.
const fdkClearIcon = fdkSvg('<path d="M18 6 6 18M6 6l12 12"/>', 'fdk-clear-icon', 2.25);
const fdkChevronIcon = fdkSvg('<polyline points="6 9 12 15 18 9"/>', 'fdk-chevron', 2);

function initFdkCheckboxTrees(root = document) {
    root.querySelectorAll('[data-fdk-checkbox-tree]').forEach((el) => {
        if (el.__fdkTree) return;
        el.__fdkTree = true;

        let options = [];
        try {
            options = JSON.parse(el.querySelector('[data-fdk-tree-options]').textContent);
        } catch (e) {
            console.error('fdk-checkbox-tree: invalid options JSON', e, el);
            return;
        }
        const input = el.querySelector('[data-fdk-tree-input]');
        const treeRoot = el.querySelector('[data-fdk-tree-root]');

        let value = [];
        try {
            value = input.value ? JSON.parse(input.value) : [];
        } catch (e) {
            value = [];
        }

        const treeselect = new Treeselect({
            parentHtmlContainer: treeRoot,
            value: Array.isArray(value) ? value : [],
            options: options,
            isIndependentNodes: true,
            placeholder: el.dataset.placeholder || '',
            // The same clear "x" and chevron as the other fields of the kit.
            iconElements: { clear: fdkClearIcon, arrowDown: fdkChevronIcon, arrowUp: fdkChevronIcon },
        });
        // The clear icon is a span; name it for screen readers.
        const clear = treeRoot.querySelector('.treeselect-input__clear');
        if (clear && el.dataset.clearLabel) {
            clear.setAttribute('title', el.dataset.clearLabel);
            clear.setAttribute('aria-label', el.dataset.clearLabel);
        }

        treeselect.srcElement.addEventListener('input', (e) => {
            input.value = JSON.stringify(e.detail);
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
}

// ─── Toggle all collapsible groups ([data-fdk-toggle-all]) ───────────────────
// Opens all matching <details> if any is closed, otherwise closes all.
// The attribute value may hold a custom selector (default: details.fdk-collapse).

function initFdkToggleAll(root = document) {
    root.querySelectorAll('[data-fdk-toggle-all]').forEach((btn) => {
        if (btn.__fdkToggleAll) return;
        btn.__fdkToggleAll = true;
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const selector = btn.getAttribute('data-fdk-toggle-all') || 'details.fdk-collapse';
            const all = document.querySelectorAll(selector);
            const anyClosed = Array.from(all).some((d) => !d.open);
            all.forEach((d) => {
                d.open = anyClosed;
            });
        });
    });
}

// ─── Searchable record switcher ([data-fdk-switcher-search]) ────────────────
// A search box above the options filters them; Enter opens the first match,
// Escape closes the list.

// ─── Sidebar dropdowns (switchers, member menu, suite apps) ─────────────────
// <details class="dropdown"> in the sidebar: one open at a time, a click
// outside or Escape closes them.

function fdkCloseSidebarDropdowns(except = null) {
    document.querySelectorAll('.fdk-sidebar details.dropdown[open]').forEach((d) => {
        if (d !== except && !d.contains(except)) d.open = false;
    });
}

document.addEventListener('toggle', (e) => {
    const details = e.target;
    if (details instanceof HTMLDetailsElement && details.open && details.matches('.fdk-sidebar details.dropdown')) {
        fdkCloseSidebarDropdowns(details);
    }
}, true);

document.addEventListener('click', (e) => {
    const inside = e.target instanceof Element ? e.target.closest('.fdk-sidebar details.dropdown') : null;
    fdkCloseSidebarDropdowns(inside);
});

document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    const open = document.querySelector('.fdk-sidebar details.dropdown[open]');
    if (open) {
        open.open = false;
        open.querySelector('summary')?.focus();
    }
});

// ─── Navigation dropdowns ([data-fdk-nav-group]) ────────────────────────────
// Submenus of the horizontal navigation are <details>: only one is open at a
// time, and a click outside or Escape closes them.

function fdkCloseNavGroups(except = null) {
    document.querySelectorAll('details[data-fdk-nav-group][open]').forEach((d) => {
        if (d !== except) d.open = false;
    });
}

document.addEventListener('toggle', (e) => {
    const details = e.target;
    if (details instanceof HTMLDetailsElement && details.open && details.matches('[data-fdk-nav-group]')) {
        fdkCloseNavGroups(details);
    }
}, true);

document.addEventListener('click', (e) => {
    if (!(e.target instanceof Element) || !e.target.closest('details[data-fdk-nav-group]')) fdkCloseNavGroups();
});

document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    const open = e.target instanceof Element ? e.target.closest('details[data-fdk-nav-group][open]') : null;
    fdkCloseNavGroups();
    if (open) open.querySelector('summary').focus();
});

// ─── Topbar ([data-topbar], Includes/FrontdeskTopbar) ───────────────────────
// Opens/closes the search panel below the topbar (one at a time; a click
// outside or Escape closes it); a ResizeObserver exposes the topbar's height
// as --fdk-bar (the dynamic counterpart of the static --fdk-topbar layout var,
// e.g. for a sticky element positioned right below the topbar).

function fdkCloseTopbarPanels(bar, except, keepFiltering = false) {
    bar.querySelectorAll('[data-topbar-panel]').forEach((panel) => {
        if (panel === except || panel.hidden) return;
        if (keepFiltering && panel.querySelector('[data-topbar-filter]')?.value) return;
        fdkSetTopbarPanel(bar, panel, false);
    });
}

function fdkSetTopbarPanel(bar, panel, open, focusToggle = false) {
    const toggle = bar.querySelector(`[data-topbar-toggle="${panel.dataset.topbarPanel}"]`);
    panel.hidden = !open;
    toggle?.setAttribute('aria-expanded', String(open));
    if (open) {
        panel.querySelector('input:not([type="hidden"]), select')?.focus();
    } else if (focusToggle) {
        toggle?.focus();
    }
}

function initFrontdeskTopbar() {
    const bar = document.querySelector('[data-topbar]');
    if (!bar || bar.__fdkTopbar) return;
    bar.__fdkTopbar = true;

    if ('ResizeObserver' in window) {
        new ResizeObserver(() => {
            document.documentElement.style.setProperty('--fdk-bar', bar.offsetHeight + 'px');
        }).observe(bar);
    }

    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-topbar-toggle]');
        if (toggle && bar.contains(toggle)) {
            const panel = bar.querySelector(`[data-topbar-panel="${toggle.dataset.topbarToggle}"]`);
            if (panel) {
                const open = panel.hidden;
                fdkCloseTopbarPanels(bar, panel);
                fdkSetTopbarPanel(bar, panel, open);
            }
            return;
        }
        if (!bar.contains(event.target)) fdkCloseTopbarPanels(bar, null, true);
    });

    document.addEventListener('keydown', (event) => {
        const input = event.target.closest?.('[data-topbar-filter]');
        if (event.key !== 'Escape' || !input) return;
        if (input.value) {
            input.value = '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
        } else {
            fdkSetTopbarPanel(bar, input.closest('[data-topbar-panel]'), false, true);
        }
        event.stopPropagation();
    });
}

// ─── Fullscreen toggle ([data-fullscreen-toggle], Includes/FrontdeskFullscreenButton) ──
// Toggles .fdk-focus on <html> (hides Sidebar/MobileBar/Statusbar via CSS,
// never the Topbar) and, where supported, the browser's Fullscreen API. A
// failed/unavailable Fullscreen API call (common on iOS Safari) must not
// block the CSS-only toggle.

function fdkSetFocusMode(button, on) {
    document.documentElement.classList.toggle('fdk-focus', on);
    button.setAttribute('aria-pressed', String(on));
    button.title = on ? button.dataset.labelOff : button.dataset.labelOn;
    button.setAttribute('aria-label', on ? button.dataset.labelOff : button.dataset.labelOn);
}

function initFrontdeskFullscreen() {
    document.addEventListener('click', (event) => {
        const button = event.target instanceof Element ? event.target.closest('[data-fullscreen-toggle]') : null;
        if (!button) return;
        const on = button.getAttribute('aria-pressed') !== 'true';
        fdkSetFocusMode(button, on);
        try {
            if (on && document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else if (!on && document.exitFullscreen && document.fullscreenElement) {
                document.exitFullscreen().catch(() => {});
            }
        } catch (e) {
            // Fullscreen API unsupported/denied: the CSS-only toggle above already ran.
        }
    });
}

// ─── Row action menus in scrolling tables ───────────────────────────────────
// Wide tables scroll horizontally inside .fdk-table-wrapper, which would clip
// the row action dropdown. While open it is positioned fixed below (or above)
// its button and follows it on scroll and resize; it closes once the button
// leaves the viewport. (Closing on every scroll closed it right after opening
// whenever the click scrolled the row into view.)

function fdkPlaceRowActions(details) {
    const menu = details.querySelector('.dropdown-content');
    const button = details.querySelector('summary');
    if (!menu || !button) return;
    const r = button.getBoundingClientRect();
    Object.assign(menu.style, { position: 'fixed', right: 'auto', bottom: 'auto', margin: '0' });
    const below = r.bottom + 4;
    const top = below + menu.offsetHeight > window.innerHeight && r.top - 4 - menu.offsetHeight > 0
        ? r.top - 4 - menu.offsetHeight
        : below;
    menu.style.top = `${top}px`;
    menu.style.left = `${Math.max(4, r.right - menu.offsetWidth)}px`;
}

function fdkUpdateRowActions() {
    document.querySelectorAll('details.fdk-row-actions-wrap[open]').forEach((d) => {
        const r = d.querySelector('summary')?.getBoundingClientRect();
        if (!r || r.bottom < 0 || r.top > window.innerHeight || r.right < 0 || r.left > window.innerWidth) {
            d.open = false;
        } else {
            fdkPlaceRowActions(d);
        }
    });
}

document.addEventListener('toggle', (e) => {
    const details = e.target;
    if (details instanceof HTMLDetailsElement && details.open && details.matches('.fdk-row-actions-wrap')) {
        fdkPlaceRowActions(details);
    }
}, true);

document.addEventListener('scroll', (e) => {
    if (e.target instanceof Element && e.target.closest('.fdk-row-actions-wrap')) return;
    fdkUpdateRowActions();
}, true);
window.addEventListener('resize', fdkUpdateRowActions);

// ─── Column choice ([data-fdk-column-choice]) ───────────────────────────────
// The checkboxes come from a template while the menu is open.

document.addEventListener('toggle', (e) => {
    const details = e.target;
    if (!(details instanceof HTMLDetailsElement) || !details.matches('[data-fdk-column-choice]')) return;
    const body = details.querySelector('.fdk-column-choice-body');
    if (details.open) {
        body.replaceChildren(details.querySelector('template').content.cloneNode(true));
        initFdkSelectAll(body);
    } else {
        body.replaceChildren();
    }
}, true);

document.addEventListener('toggle', (e) => {
    const details = e.target;
    if (details instanceof HTMLDetailsElement && details.open && details.matches('[data-fdk-switcher-search]')) {
        const input = details.querySelector('input[type=search]');
        input.value = '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        // The list is still hidden while daisyUI's open transition starts.
        requestAnimationFrame(() => input.focus());
    }
}, true);

document.addEventListener('input', (e) => {
    const details = e.target instanceof Element ? e.target.closest('[data-fdk-switcher-search]') : null;
    if (!details) return;
    const q = e.target.value.trim().toLowerCase();
    let shown = 0;
    details.querySelectorAll('li[data-search]').forEach((li) => {
        const match = !q || li.dataset.search.includes(q);
        li.hidden = !match;
        shown += match ? 1 : 0;
    });
    details.querySelector('.fdk-switcher-empty').hidden = shown > 0;
});

document.addEventListener('keydown', (e) => {
    const details = e.target instanceof Element ? e.target.closest('[data-fdk-switcher-search]') : null;
    if (!details) return;
    if (e.key === 'Escape') {
        details.open = false;
        details.querySelector('summary').focus();
    } else if (e.key === 'Enter' && e.target.matches('input[type=search]')) {
        e.preventDefault();
        const first = details.querySelector('li[data-search]:not([hidden]) a');
        if (first) window.location.href = first.href;
    }
});

// ─── Select all / none for checkbox sets ([data-fdk-select-all]) ────────────
// The attribute holds the label of "all", data-fdk-select-none the one of
// "none"; disabled checkboxes are left as they are.

function initFdkSelectAll(root = document) {
    root.querySelectorAll('[data-fdk-select-all]').forEach((set) => {
        if (set.__fdkSelectAll) return;
        set.__fdkSelectAll = true;
        const button = (label, checked) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'link link-hover link-primary';
            b.textContent = label;
            b.addEventListener('click', () => {
                set.querySelectorAll('input[type=checkbox]:not(:disabled)').forEach((c) => {
                    if (c.checked !== checked) {
                        c.checked = checked;
                        c.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            });
            return b;
        };
        const bar = document.createElement('div');
        bar.className = 'fdk-select-all flex gap-3 mb-1 text-sm';
        bar.append(button(set.dataset.fdkSelectAll, true), button(set.dataset.fdkSelectNone || '–', false));
        set.parentNode.insertBefore(bar, set);
    });
}

// Chart colours may name the theme's colours ("var(--color-warning)"), so a
// chart matches the icons and badges of the same thing and follows the theme.
// The canvas does not know CSS variables: they become rgb() here, read back
// from a painted pixel (theme colours are oklch(), which Chart.js cannot mix).
const fdkCssVar = /^var\((--[\w-]+)\)$/;
let fdkColorProbe = null;

function fdkResolveColor(value) {
    const match = typeof value === 'string' ? value.match(fdkCssVar) : null;
    if (!match) return value;
    const css = getComputedStyle(document.documentElement).getPropertyValue(match[1]).trim();
    if (!css) return value;
    fdkColorProbe ??= document.createElement('canvas').getContext('2d', { willReadFrequently: true });
    fdkColorProbe.clearRect(0, 0, 1, 1);
    fdkColorProbe.fillStyle = css;
    fdkColorProbe.fillRect(0, 0, 1, 1);
    const [r, g, b] = fdkColorProbe.getImageData(0, 0, 1, 1).data;
    return `rgb(${r}, ${g}, ${b})`;
}

function fdkResolveColors(node) {
    if (Array.isArray(node)) return node.map(fdkResolveColors);
    if (node && typeof node === 'object') {
        return Object.fromEntries(Object.entries(node).map(([key, value]) => [key, fdkResolveColors(value)]));
    }
    return fdkResolveColor(node);
}

function initFdkCharts(root = document) {
    root.querySelectorAll('[data-fdk-chart]').forEach((canvas) => {
        if (canvas.__fdkChart) {
            canvas.__fdkChart.destroy();
        }
        try {
            const config = fdkResolveColors(JSON.parse(canvas.getAttribute('data-fdk-chart')));
            canvas.__fdkChart = new Chart(canvas, config);
        } catch (err) {
            console.error('fdk-chart: invalid config', err, canvas);
        }
    });
}

// ─── Columns of an export ([data-fdk-export-columns], ExportColumnsField) ────
function initFdkExportColumns(root = document) {
    root.querySelectorAll('[data-fdk-export-columns]').forEach((box) => {
        if (box.__fdkExport) {
            return;
        }
        box.__fdkExport = true;
        const choices = JSON.parse(box.dataset.choices || '[]');
        const titles = Object.fromEntries(choices.map((c) => [c.name, c.title]));
        const input = box.querySelector('[data-fdk-export-value]');
        const list = box.querySelector('[data-fdk-export-chosen]');
        const add = box.querySelector('[data-fdk-export-add]');
        let chosen = [];
        try {
            chosen = JSON.parse(input.value || '[]').filter((c) => titles[c.name] !== undefined);
        } catch (e) {
            chosen = [];
        }
        let dragged = null;
        const save = () => {
            input.value = JSON.stringify(chosen);
        };
        const button = (label, text, handler) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-ghost btn-xs';
            b.textContent = text;
            b.title = label;
            b.setAttribute('aria-label', label + ': ' + text);
            b.addEventListener('click', handler);
            return b;
        };
        const render = () => {
            list.replaceChildren();
            chosen.forEach((column, index) => {
                const li = document.createElement('li');
                li.className = 'flex items-center gap-2 bg-base-200 rounded px-2 py-1';
                li.draggable = true;
                li.dataset.name = column.name;
                const name = document.createElement('span');
                name.className = 'flex-1 cursor-move';
                name.textContent = titles[column.name];
                const width = document.createElement('input');
                width.type = 'number';
                width.min = '0';
                width.className = 'input input-xs w-20';
                width.placeholder = box.dataset.labelWidth;
                width.setAttribute('aria-label', box.dataset.labelWidth + ': ' + titles[column.name]);
                width.value = column.width || '';
                width.addEventListener('input', () => {
                    column.width = parseInt(width.value, 10) || null;
                    save();
                });
                li.append(
                    name,
                    width,
                    button(box.dataset.labelUp, '↑', () => {
                        if (index > 0) {
                            [chosen[index - 1], chosen[index]] = [chosen[index], chosen[index - 1]];
                            render();
                        }
                    }),
                    button(box.dataset.labelDown, '↓', () => {
                        if (index < chosen.length - 1) {
                            [chosen[index + 1], chosen[index]] = [chosen[index], chosen[index + 1]];
                            render();
                        }
                    }),
                    button(box.dataset.labelRemove, '✕', () => {
                        chosen.splice(index, 1);
                        render();
                    }),
                );
                li.addEventListener('dragstart', () => {
                    dragged = index;
                });
                li.addEventListener('dragover', (e) => e.preventDefault());
                li.addEventListener('drop', (e) => {
                    e.preventDefault();
                    if (dragged === null || dragged === index) {
                        return;
                    }
                    const [moved] = chosen.splice(dragged, 1);
                    chosen.splice(index, 0, moved);
                    dragged = null;
                    render();
                });
                list.append(li);
            });
            add.querySelectorAll('option[value]:not([value=""])').forEach((o) => o.remove());
            choices.filter((c) => !chosen.some((x) => x.name === c.name)).forEach((c) => {
                const option = document.createElement('option');
                option.value = c.name;
                option.textContent = c.title;
                add.append(option);
            });
            save();
        };
        add.addEventListener('change', () => {
            if (add.value) {
                chosen.push({ name: add.value, width: null });
                add.value = '';
                render();
            }
        });
        render();
    });
}

// "Set up export …" keeps the filters of the list as they are now.
document.addEventListener('click', (e) => {
    const link = e.target instanceof Element ? e.target.closest('a[data-fdk-export-create]') : null;
    if (link) {
        link.href = link.href.split('?')[0] + '?from=' + encodeURIComponent(window.location.search.substring(1));
    }
});

// ─── Long timeline entries ([data-fdk-clamp]) ───────────────────────────────
// Entries taller than about five lines are closed with a button "Show more".
function initFdkClamp(root = document) {
    const more = document.documentElement.lang === 'de' ? 'mehr anzeigen' : 'show more';
    const less = document.documentElement.lang === 'de' ? 'weniger anzeigen' : 'show less';
    root.querySelectorAll('[data-fdk-clamp]').forEach((el) => {
        if (el.__fdkClamp) {
            return;
        }
        el.__fdkClamp = true;
        const lineHeight = parseFloat(getComputedStyle(el).lineHeight) || 20;
        if (el.scrollHeight <= lineHeight * 7) {
            return;
        }
        el.classList.add('is-clamped');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-link btn-xs px-0 fdk-clamp-toggle';
        button.textContent = more;
        button.setAttribute('aria-expanded', 'false');
        button.addEventListener('click', () => {
            const open = el.classList.toggle('is-expanded');
            button.textContent = open ? less : more;
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        el.after(button);
    });
}

document.addEventListener('htmx:afterSwap', (e) => {
    if (e.detail && e.detail.target instanceof Element) {
        initFdkClamp(e.detail.target);
    }
});

// ─── Record cards ([data-fdk-card], layout 'tabs') ──────────────────────────
// The browser remembers per card whether the member opened or closed it.
function initFdkCards(root = document) {
    root.querySelectorAll('details[data-fdk-card]').forEach((details) => {
        if (details.__fdkCard) {
            return;
        }
        details.__fdkCard = true;
        const key = details.getAttribute('data-fdk-card');
        try {
            const stored = window.localStorage.getItem(key);
            if (stored === '1') {
                details.open = true;
            } else if (stored === '0') {
                details.open = false;
            }
        } catch (e) {
            // storage unavailable: keep the default state
        }
        details.addEventListener('toggle', () => {
            try {
                window.localStorage.setItem(key, details.open ? '1' : '0');
            } catch (e) {
                // ignore
            }
        });
    });
}

// ─── List toolbar and filter panel (config filter_panel) ────────────────────
// "Filter" opens the panel (below the toolbar on large screens, a drawer on smaller ones).
document.addEventListener('click', (e) => {
    const toggle = e.target instanceof Element ? e.target.closest('[data-fdk-filter-toggle]') : null;
    const panel = document.getElementById('fdk-filter-panel');
    if (!toggle || !panel) {
        return;
    }
    const backdrop = document.querySelector('.fdk-filter-backdrop');
    let open;
    if (window.matchMedia('(min-width: 1024px)').matches) {
        open = panel.classList.toggle('lg-open');
    } else {
        open = panel.classList.toggle('is-open');
        if (backdrop) {
            backdrop.hidden = !open;
        }
    }
    document.querySelectorAll('.fdk-filter-button').forEach((b) => b.setAttribute('aria-expanded', open ? 'true' : 'false'));
    if (open) {
        panel.querySelector('input, select, textarea')?.focus();
    }
});

// "+" in the filter panel: a menu of the filters not shown yet; the chosen
// one is shown (and focused), its entry leaves the menu. With many filters
// a search box above the menu narrows it (Enter takes the first match).
window.fdkAddFilter = () => ({
    open: false,
    alignEnd: false,
    query: '',
    items() {
        return Array.from(this.$root.querySelectorAll('[data-fdk-add-filter-option]'));
    },
    matches(li) {
        const q = this.query.trim().toLowerCase();
        return !q || li.textContent.toLowerCase().includes(q);
    },
    anyMatch() {
        return this.items().some((li) => this.matches(li));
    },
    toggle() {
        if (this.open) {
            this.close();
            return;
        }
        this.query = '';
        this.open = true;
        this.$nextTick(() => {
            this.alignEnd = false;
            this.alignEnd = this.$refs.menu.getBoundingClientRect().right > document.documentElement.clientWidth - 8;
            (this.$refs.query || this.$root.querySelector('[role=menuitem]'))?.focus();
        });
    },
    close(focusButton = false) {
        if (!this.open) {
            return;
        }
        this.open = false;
        if (focusButton) {
            this.$refs.button.focus();
        }
    },
    focusItem(step) {
        const buttons = this.items().filter((li) => this.matches(li)).map((li) => li.querySelector('button'));
        if (!buttons.length) {
            return;
        }
        const at = buttons.indexOf(document.activeElement);
        const next = step === 0 ? 0 : (at + step + buttons.length) % buttons.length;
        buttons[at === -1 && step < 0 ? buttons.length - 1 : next].focus();
    },
    addFirst() {
        const li = this.items().find((item) => this.matches(item));
        if (li) {
            this.add(li);
        }
    },
    add(li) {
        // Everything before the entry is removed: called from its button,
        // Alpine finds $root and $refs through that element.
        const field = document.querySelector('[data-fdk-filter-name="' + CSS.escape(li.dataset.fdkAddFilterOption) + '"]');
        const root = this.$root;
        const last = this.items().length <= 1;
        this.open = false;
        this.query = '';
        li.remove();
        if (last) {
            root.hidden = true;
        }
        if (field) {
            field.hidden = false;
            field.querySelector('[data-fdk-autofocus], .treeselect-input__edit, input:not([type=hidden]), select, textarea')?.focus();
        }
    },
});

// The list was reloaded: update the count on "Filter (n)".
document.addEventListener('htmx:afterSwap', (e) => {
    const chips = e.detail && e.detail.target ? e.detail.target.querySelector('[data-fdk-active-filters]') : null;
    if (!chips) {
        return;
    }
    const count = parseInt(chips.getAttribute('data-fdk-active-filters'), 10) || 0;
    document.querySelectorAll('[data-fdk-filter-count]').forEach((badge) => {
        badge.textContent = String(count);
        badge.hidden = count === 0;
    });
});

// ─── Global search overlay (Includes/SearchOverlay) ─────────────────────────
function fdkOpenSearch() {
    const dialog = document.getElementById('fdk-search');
    if (!dialog || dialog.open) {
        return;
    }
    dialog.showModal();
    const input = dialog.querySelector('[data-fdk-search-input]');
    if (input) {
        input.focus();
        input.select();
    }
}
window.fdkOpenSearch = fdkOpenSearch;

document.addEventListener('click', (e) => {
    const opener = e.target instanceof Element ? e.target.closest('[data-fdk-search-open]') : null;
    if (opener && document.getElementById('fdk-search')) {
        e.preventDefault();
        opener.closest('details')?.removeAttribute('open');
        fdkOpenSearch();
    }
});

// Escape closes the search (also from the search field, which would otherwise
// only clear its text). "/" opens it: a key of hotkeys.js, see initHotkeys below.
document.addEventListener('keydown', (e) => {
    const dialog = document.getElementById('fdk-search');
    if (e.key === 'Escape' && dialog && dialog.open) {
        e.preventDefault();
        dialog.close();
    }
});

// A select field that navigates (view select of the list toolbar).
document.addEventListener('change', (e) => {
    const select = e.target instanceof HTMLSelectElement ? e.target : null;
    if (select && select.matches('[data-fdk-navigate]') && select.value) {
        window.location.href = select.value;
    }
});

// Switcher as a select field: go to the chosen record.
document.addEventListener('change', (e) => {
    const select = e.target instanceof HTMLSelectElement ? e.target : null;
    if (select && select.matches('[data-fdk-switcher-select]') && select.value) {
        window.location.href = select.value;
    }
});

// A card that an old link to a page leads to (or #card-<key>): open and in view.
function focusFdkCard() {
    const hash = window.location.hash.startsWith('#card-') ? document.getElementById(window.location.hash.substring(1)) : null;
    const card = document.querySelector('details[data-fdk-card-focus]') || hash;
    if (card instanceof HTMLDetailsElement) {
        card.open = true;
        card.scrollIntoView({ block: 'start' });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initFdkCards();
    focusFdkCard();
    initFdkClamp();
    initFdkExportColumns();
    Alpine.start();
    createIcons({ icons: fdkIcons });
    initFdkCharts();
    initFdkCheckboxTrees();
    initFdkToggleAll();
    initFdkSelectAll();
    initFrontdeskTopbar();
    initFrontdeskFullscreen();
    initToasts(document.getElementById('fdk-toasts'));
    initTheme();
    initHotkeys();
    // "/": the search overlay, else the search field of the sidebar.
    const fdkSidebarSearch = () => document.querySelector('.fdk-sidebar-search input[type=search]');
    registerHotkey({
        keys: '/',
        label: document.getElementById('fdk-hotkeys')?.dataset.labelSearch || 'Search',
        when: () => !!document.getElementById('fdk-search') || !!fdkSidebarSearch()?.checkVisibility?.(),
        handler: () => {
            if (document.getElementById('fdk-search')) {
                fdkOpenSearch();
                return;
            }
            const input = fdkSidebarSearch();
            input.focus();
            input.select();
        },
    });
});

// ─── Bulk bar: selection, counter, "all matches", dialogs ───────────────────
// The chosen rows stay checked when the list is reloaded (filters, paging).
// "Select all N matches" (shown when the whole page is checked and the filter
// has more matches) sends all=1 instead of the ids: the server applies the
// action to all records of the filtered list (the query string of the page).
// Changing a filter ends that mode, paging keeps it. Actions with fields open
// their dialog in the modal.

let fdkKeptIds = null;
let fdkBulkAll = false;

function fdkBulkForm() {
    return document.getElementById('fdk-bulk-form');
}

function fdkRowBoxes() {
    return Array.from(document.querySelectorAll('#fdk-list-region input[name="ids[]"]'));
}

function fdkBulkUpdate() {
    const form = fdkBulkForm();
    if (!form) return;
    const boxes = fdkRowBoxes();
    const checked = boxes.filter((c) => c.checked).length;
    const wrapper = document.querySelector('#fdk-list-region [data-fdk-total]');
    const total = wrapper ? parseInt(wrapper.dataset.fdkTotal, 10) || 0 : 0;
    const counter = form.querySelector('.fdk-bulk-count');
    const allButton = form.querySelector('.fdk-bulk-all');
    const label = (name, count) => (form.dataset[name] || '').replace('{count}', count);
    if (fdkBulkAll && (checked < boxes.length || boxes.length === 0)) {
        fdkBulkAll = false;
    }
    form.elements.all.value = fdkBulkAll ? '1' : '';
    if (fdkBulkAll) {
        counter.textContent = label('labelAllSelected', total);
        counter.hidden = false;
        allButton.textContent = label('labelClear', total);
        allButton.hidden = false;
        return;
    }
    counter.textContent = label('labelCount', checked);
    counter.hidden = checked === 0;
    const offerAll = boxes.length > 0 && checked === boxes.length && total > boxes.length;
    allButton.textContent = label('labelSelectAll', total);
    allButton.hidden = !offerAll;
}

document.addEventListener('click', (e) => {
    const button = e.target instanceof Element ? e.target.closest('#fdk-bulk-form .fdk-bulk-all') : null;
    if (!button) return;
    if (fdkBulkAll) {
        fdkBulkAll = false;
        fdkRowBoxes().forEach((c) => { c.checked = false; });
        const head = document.querySelector('#fdk-list-region thead input[type=checkbox]');
        if (head) head.checked = false;
    } else {
        fdkBulkAll = true;
    }
    fdkBulkUpdate();
});

// Row checkboxes and the "select all" checkbox in the table head (which sets
// the rows without change events).
document.addEventListener('change', (e) => {
    if (e.target instanceof Element && e.target.closest('#fdk-list-region')) fdkBulkUpdate();
});
document.addEventListener('click', (e) => {
    if (e.target instanceof Element && e.target.matches('#fdk-list-region thead input[type=checkbox]')) {
        setTimeout(fdkBulkUpdate);
    }
});

// ─── Modal (#fdk-modal) ──────────────────────────────────────────────────────
// The content of a closed modal is removed (and the box scrolled to the top), so
// the next one opens empty with the spinner instead of showing the last form until
// its own has loaded. "close" does not bubble: listen in the capture phase.
document.addEventListener('close', (e) => {
    const dialog = e.target;
    if (!(dialog instanceof HTMLDialogElement) || dialog.id !== 'fdk-modal') {
        return;
    }
    dialog.querySelector('#fdk-modal-content')?.replaceChildren();
    const box = dialog.querySelector('.modal-box');
    if (box) {
        box.scrollTop = 0;
    }
}, true);

window.fdkBulkSubmit = (form) => {
    const option = form.BulkAction.selectedOptions[0];
    form.elements.all.value = fdkBulkAll ? '1' : '';
    form.BackURL.value = window.location.pathname + window.location.search;
    if (option && option.dataset.fields) {
        const modal = document.getElementById('fdk-modal');
        htmx.ajax('POST', form.dataset.bulkdialogLink + window.location.search, {
            source: form,
            target: '#fdk-modal-content',
        }).then(() => modal && modal.showModal());
        return false;
    }
    if (option && option.dataset.confirm) {
        // "{count}" in the question becomes the number of records the action
        // runs on: all matches when "select all matches" is on, else the
        // checked rows.
        const wrapper = document.querySelector('#fdk-list-region [data-fdk-total]');
        const count = fdkBulkAll && wrapper
            ? parseInt(wrapper.dataset.fdkTotal, 10) || 0
            : fdkRowBoxes().filter((c) => c.checked).length;
        if (!window.confirm(option.dataset.confirm.replaceAll('{count}', count))) {
            return false;
        }
    }
    form.action = form.dataset.bulkLink + window.location.search;
    form.target = option && option.dataset.newWindow ? '_blank' : '';
    return true;
};

document.addEventListener('htmx:beforeSwap', (e) => {
    const target = e.detail.target;
    if (target && target.id === 'fdk-list-region') {
        fdkKeptIds = new Set(Array.from(target.querySelectorAll('input[name="ids[]"]:checked'), (c) => c.value));
        const source = e.detail.requestConfig && e.detail.requestConfig.elt;
        if (source instanceof Element && source.closest('.fdk-filter-bar')) {
            fdkBulkAll = false;
        }
    }
});

document.addEventListener('DOMContentLoaded', fdkBulkUpdate);

document.addEventListener('htmx:afterSwap', (e) => {
    createIcons({ icons: fdkIcons });
    initFdkCharts(e.target || document);
    initFdkCheckboxTrees(e.target || document);
    initFdkToggleAll(e.target || document);
    initFdkSelectAll(e.target || document);
    if (fdkKeptIds && e.target && e.target.id === 'fdk-list-region') {
        e.target.querySelectorAll('input[name="ids[]"]').forEach((c) => {
            if (fdkBulkAll || fdkKeptIds.has(c.value)) {
                c.checked = true;
            }
        });
        const head = e.target.querySelector('thead input[type=checkbox]');
        if (head && fdkBulkAll) head.checked = true;
        fdkKeptIds = null;
        fdkBulkUpdate();
    }
});

// Export links: use the filters currently in the address bar (htmx updates
// them without reloading the page header), plus the link's own parameters.
document.addEventListener('click', (e) => {
    const link = e.target instanceof Element ? e.target.closest('a[data-fdk-keep-query]') : null;
    if (!link) {
        return;
    }
    const params = new URLSearchParams(window.location.search);
    params.delete('export');
    new URLSearchParams(link.getAttribute('data-fdk-keep-query') || '').forEach((value, key) => params.set(key, value));
    const query = params.toString();
    link.href = link.href.split('?')[0] + (query ? '?' + query : '');
});

// ─── Only the page scrolls (FrontdeskShell.scroll_main) ─────────────────────
// The browser restores the window's position on back and forward, not that of
// .fdk-main: kept per address for the session and set again on back/forward.
(() => {
    const KEY = 'fdk-main-scroll:';
    const main = () => document.querySelector('.fdk-scroll-main .fdk-main');
    window.addEventListener('pagehide', () => {
        const el = main();
        if (!el) {
            return;
        }
        try {
            sessionStorage.setItem(KEY + location.href, String(el.scrollTop));
        } catch (e) {
            // No storage: back starts at the top.
        }
    });
    document.addEventListener('DOMContentLoaded', () => {
        const el = main();
        const nav = performance.getEntriesByType('navigation')[0];
        if (!el || !nav || nav.type !== 'back_forward') {
            return;
        }
        try {
            const top = sessionStorage.getItem(KEY + location.href);
            if (top !== null) {
                el.scrollTop = Number(top) || 0;
            }
        } catch (e) {
            // No storage.
        }
    });
})();

// "Generate a secure password" below confirmed password fields (password.js).
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initPasswordGenerators());
} else {
    initPasswordGenerators();
}
document.addEventListener('htmx:afterSettle', (e) => initPasswordGenerators(e.target));
