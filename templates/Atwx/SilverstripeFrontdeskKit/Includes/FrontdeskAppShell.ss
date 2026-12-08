<%-- The app shell (FrontdeskShell, docs/app-shell.md): on large screens the sidebar on the left
     and next to it the top bar and the page; on phones the header with the menu button, the
     sidebar sliding in and the bar at the bottom. Toasts above everything, the list of keyboard
     shortcuts ("?"). Place in <body>
     when $FrontdeskShell is set, with the page as PageContent=$Layout ($Layout itself is
     only filled in the main template, not in an include). With FrontdeskShell.scroll_main only
     the page scrolls (.fdk-scroll-main). --%>
<div class="drawer lg:drawer-open<% if $FrontdeskShell.ScrollMain %> fdk-scroll-main<% end_if %>">
    <input id="fdk-drawer" type="checkbox" class="drawer-toggle">
    <div class="drawer-content flex flex-col min-h-screen min-w-0">
        <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskMobileHeader DrawerId='fdk-drawer', Logo=$FrontdeskShell.Logo, HeaderTitle=$FrontdeskShell.HeaderTitle, AppName=$FrontdeskShell.AppName, Notifications=$FrontdeskShell.Notifications %>
        <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskTopbar %>
        <main class="fdk-main flex-1 w-full">
            $PageContent
        </main>
        <% with $FrontdeskShell %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskMobileBar %><% end_with %>
    </div>
    <div class="drawer-side z-40">
        <label for="fdk-drawer" class="drawer-overlay" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskAppShell.CLOSE_MENU 'Close menu' %>"></label>
        <% with $FrontdeskShell %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar %><% end_with %>
    </div>
</div>
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskToasts %>
<% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskHotkeys %>
