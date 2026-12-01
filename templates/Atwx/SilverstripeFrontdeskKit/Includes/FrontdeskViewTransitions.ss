<%-- View transitions between pages (docs/view-transitions.md): place in <head>. The browser
     blends from one page to the next while sidebar, top bar, phone header and bar stay put;
     the sidebar keeps its scroll position. The new page is shown once its sidebar is there
     (rel="expect" up to its end), so it does not flicker. Browsers without view transitions
     load pages as before. --%>
<link rel="stylesheet" href="$resourceURL('atwx/silverstripe-frontdesk-kit:client/dist/frontdesk-transitions.css')">
<script src="$resourceURL('atwx/silverstripe-frontdesk-kit:client/dist/frontdesk-transitions.js')"></script>
<link rel="expect" href="#fdk-sidebar-end" blocking="render">
