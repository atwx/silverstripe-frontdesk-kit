<%-- The member's own settings (PreferencesController): the appearance, then what the app
     adds (Includes/FrontdeskPreferencesExtra). --%>
<div class="fdk-manager max-w-3xl flex flex-col gap-6">
    <section class="card card-border bg-base-100 p-4">
        <h2 class="text-lg font-semibold mb-3"><%t Atwx\SilverstripeFrontdeskKit\Controller\PreferencesController.APPEARANCE 'Appearance' %></h2>
        <div class="flex flex-wrap items-center gap-3 text-sm">
            <span class="w-40"><%t Atwx\SilverstripeFrontdeskKit\Controller\PreferencesController.THEME 'Colours' %></span>
            <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskThemeToggle %>
            <span class="basis-full text-base-content/60"><%t Atwx\SilverstripeFrontdeskKit\Controller\PreferencesController.THEME_HELP 'Kept in this browser and applied at once.' %></span>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-sm mt-3">
            <span class="w-40"><%t Atwx\SilverstripeFrontdeskKit\Controller\PreferencesController.HOTKEYS 'Keyboard' %></span>
            <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskHotkeysToggle %>
            <span class="basis-full text-base-content/60"><%t Atwx\SilverstripeFrontdeskKit\Controller\PreferencesController.HOTKEYS_HELP 'Press "?" for the list of keys. Kept in this browser.' %></span>
        </div>
    </section>
    <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskPreferencesExtra %>
</div>
