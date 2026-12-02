<%-- Phones and tablets: a bar at the top with the menu button (opens the
     sidebar drawer), the app's mark and a title; stays while the page scrolls,
     hidden on large screens and in focus mode. See docs/sidebar.md.
     $DrawerId: id of the drawer's checkbox (default fdk-drawer).
     $Logo: URL of the app's mark. $HeaderTitle: e.g. the current area; $AppName when
     empty (not "Title": that would be the page's own when left out).
     $Notifications: optional ArrayData{Link, Count, Active}, the bell on the right
       (Includes/FrontdeskNotificationBell).
     Other extras on the right: override Includes/FrontdeskMobileHeaderExtra in the app. --%>
<header class="fdk-mobile-header navbar bg-base-100 shadow-sm lg:hidden sticky top-0 z-30">
    <label for="<% if $DrawerId %>$DrawerId.ATT<% else %>fdk-drawer<% end_if %>" class="btn btn-ghost btn-square" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskMobileHeader.OPEN_MENU 'Open menu' %>">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>
    </label>
    <a href="/" class="flex-1 min-w-0 flex items-center gap-2 font-semibold">
        <% if $Logo %><img src="$Logo.ATT" alt="" class="h-6 w-auto max-w-24 shrink-0 object-contain"><% end_if %>
        <span class="truncate"><% if $HeaderTitle %>$HeaderTitle<% else %>$AppName<% end_if %></span>
    </a>
    <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskMobileHeaderExtra %>
    <% if $Notifications %><% with $Notifications %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskNotificationBell %><% end_with %><% end_if %>
</header>
