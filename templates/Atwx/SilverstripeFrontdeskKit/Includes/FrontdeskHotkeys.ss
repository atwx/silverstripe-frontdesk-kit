<%-- The list of keyboard shortcuts that opens with "?" (client/src/js/hotkeys.js, docs/hotkeys.md).
     The script fills it with the keys that work on the page right now. Part of FrontdeskAppShell and
     FrontdeskHeader; an app with its own layout places it once per page, e.g. before </body>.
     Without it "?" does nothing; the other keys still work. --%>
<dialog id="fdk-hotkeys" class="modal fdk-hotkeys" aria-labelledby="fdk-hotkeys-title"
        data-label-help="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskHotkeys.HELP 'Show keyboard shortcuts' %>"
        data-label-search="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskHotkeys.SEARCH 'Search' %>"
        data-label-general="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskHotkeys.GENERAL 'General' %>"
        data-label-then="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskHotkeys.THEN 'then' %>"
        data-label-empty="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskHotkeys.EMPTY 'No keyboard shortcuts on this page.' %>">
    <div class="modal-box max-w-lg">
        <h2 id="fdk-hotkeys-title" class="text-lg font-semibold mb-4"><%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskHotkeys.TITLE 'Keyboard shortcuts' %></h2>
        <div data-fdk-hotkeys-list></div>
        <div class="modal-action">
            <form method="dialog"><button class="btn btn-sm"><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.ACTION_CLOSE 'Close' %></button></form>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop"><button><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.ACTION_CLOSE 'Close' %></button></form>
</dialog>
