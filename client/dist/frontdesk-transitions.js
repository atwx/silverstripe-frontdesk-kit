/*
 * View transitions between pages (Includes/FrontdeskViewTransitions, docs/view-transitions.md):
 * the sidebar keeps its scroll position from page to page, so it looks like it stays put.
 * Plain script in <head> (not bundled): the position is back before the new page is shown
 * (pagereveal, with <link rel="expect"> up to the end of the sidebar), else on DOMContentLoaded.
 */
(function () {
    var KEY = 'fdk-sidebar-scroll';

    function scroller() {
        return document.querySelector('.fdk-sidebar [data-fdk-sidebar-scroll]');
    }

    function save() {
        var el = scroller();
        if (!el) {
            return;
        }
        try {
            sessionStorage.setItem(KEY, String(el.scrollTop));
        } catch (e) {
            // No storage (private mode): the sidebar starts at the top.
        }
    }

    function restore() {
        var el = scroller();
        var value = null;
        if (!el) {
            return;
        }
        try {
            value = sessionStorage.getItem(KEY);
        } catch (e) {
            return;
        }
        if (value !== null) {
            el.scrollTop = Number(value) || 0;
        }
    }

    window.addEventListener('pageswap', save);
    window.addEventListener('pagehide', save);
    window.addEventListener('pagereveal', restore);
    document.addEventListener('DOMContentLoaded', restore);
    // Trees drawn by script (frontdesk-tree.js) change the height: once more after them.
    document.addEventListener('fdk-tree:ready', restore);
    window.fdkRestoreSidebarScroll = restore;
})();
