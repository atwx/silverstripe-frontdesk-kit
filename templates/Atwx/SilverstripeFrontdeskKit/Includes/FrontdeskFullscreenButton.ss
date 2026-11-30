<%-- Toggles .fdk-focus on <html> (main.js initFrontdeskFullscreen): hides
     Sidebar/MobileBar/Statusbar, never the Topbar. Two SVGs, shown/hidden by
     the .fdk-focus class (see preset.css). --%>
<button type="button" class="fdk-fullscreen-toggle btn btn-sm btn-ghost btn-square" data-fullscreen-toggle aria-pressed="false"
        data-label-on="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskFullscreenButton.ENTER 'Full screen' %>" data-label-off="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskFullscreenButton.EXIT 'Exit full screen' %>"
        title="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskFullscreenButton.ENTER 'Full screen' %>" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskFullscreenButton.ENTER 'Full screen' %>">
    <svg class="fdk-fs-enter" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3M21 8V5a2 2 0 0 0-2-2h-3M3 16v3a2 2 0 0 0 2 2h3M16 21h3a2 2 0 0 0 2-2v-3"/></svg>
    <svg class="fdk-fs-exit" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3v3a2 2 0 0 1-2 2H3M21 8h-3a2 2 0 0 1-2-2V3M3 16h3a2 2 0 0 1 2 2v3M16 21v-3a2 2 0 0 1 2-2h3"/></svg>
</button>
