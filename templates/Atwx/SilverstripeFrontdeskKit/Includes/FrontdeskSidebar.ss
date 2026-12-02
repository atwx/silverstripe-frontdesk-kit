<%-- The kit's sidebar navigation: a fixed-width shell with a scrollable middle
     section and a fixed header/footer. See docs/sidebar.md.
     $Icon: HTML slot, a small fixed app icon (links home), shown to the left
       of $Switcher when a Switcher is set — the switcher replaces $Brand's
       text, not the app's own icon.
     $Brand: HTML slot, shown only if $Switcher is not set (plain logo+appname).
     $Switcher: optional FrontdeskSidebarSwitcher, replaces $Brand in the header.
     Includes/FrontdeskSidebarHeadExtra: slot on the right of the head (e.g. a
       notification bell); empty here, override it in the app.
     $Search: optional ArrayData{Action, Placeholder, Label, Hidden}, a search field
       below the head (Includes/FrontdeskSearchField, GET, parameter q; Hidden: an
       ArrayList of {Name, Value}, more parameters, e.g. the area searched in);
     $Notifications: optional ArrayData{Link, Count, Active}, the bell
       (Includes/FrontdeskNotificationBell) next to the search field, else in the head;
       Includes/FrontdeskSidebarSearchExtra: slot on its right (e.g. a bell).
     $Sections: ArrayList of ArrayData{Title, Link, Icon, Active, Switcher,
       Items, Tree, Note, Tight, Key}: Tree, a View\FrontdeskSidebarTree below the items; with a Link the title is the section's first row
       (bold, its own Icon, active like an entry), without one a small
       heading; Note: muted text below; Tight: less space after it; Key:
       data-fdk-section, for the app's scripts. The lists have no side padding of
       their own: entries end where the search field and the switcher end.
     $Tools + $ToolsOpen: collapsible "Administration" block near the bottom.
     $CurrentMember, $MemberName, $FooterExtra: footer avatar + member menu;
     $PreferencesLink: the member's settings page (no entry without it);
     $ProfileLink: "Profile" (default: the kit's profile).
     $LoginLink: without a member (FrontdeskShell guests), a "Log in" button instead.
     $FooterExtra: more <li> rows, best with an <i data-lucide> icon like the others.
     Next to the member: the suite's apps ($FrontdeskAppSwitcher, when switched on). --%>
<nav class="fdk-sidebar flex flex-col h-full bg-base-100 border-r border-base-300" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.NAVIGATION 'Navigation' %>">
    <div class="fdk-sidebar-head shrink-0 flex items-center gap-1.5 px-3 pt-4 pb-2">
        <% if $Switcher %>
            <% if $Icon %><a href="/" class="shrink-0 flex items-center" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.HOME 'Home' %>">$Icon.RAW</a><% end_if %>
            <div class="flex-1 min-w-0">
                <% with $Switcher %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarSwitcher %><% end_with %>
            </div>
        <% else_if $Brand %>
            $Brand.RAW
        <% end_if %>
        <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarHeadExtra %>
        <% if $Notifications && not $Search %><% with $Notifications %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskNotificationBell %><% end_with %><% end_if %>
    </div>
    <% if $Search %>
    <div class="fdk-sidebar-search shrink-0 flex items-center gap-1 px-3 pt-2 pb-2">
        <% with $Search %>
        <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSearchField SearchAction=$Action, SearchPlaceholder=$Placeholder, SearchLabel=$Label, SearchHidden=$Hidden, SearchClass='flex-1 min-w-0' %>
        <% end_with %>
        <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarSearchExtra %>
        <% if $Notifications %><% with $Notifications %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskNotificationBell %><% end_with %><% end_if %>
    </div>
    <% end_if %>
    <div class="flex-1 min-h-0 overflow-y-auto px-3 pb-3" data-fdk-sidebar-scroll>
        <% loop $Sections %>
        <div class="<% if $Tight %>mb-2<% else %>mb-4<% end_if %>"<% if $Key %> data-fdk-section="$Key.ATT"<% end_if %>>
            <% if $Switcher %>
                <% with $Switcher %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarSwitcher %><% end_with %>
            <% end_if %>
            <% if $Link %><% else_if $Title %>
                <p class="px-3 py-1 text-sm font-semibold text-base-content/60">$Title</p>
            <% end_if %>
            <% if $Items || $Link %>
            <ul class="menu w-full px-0 gap-0.5<% if $Link %><% else_if $Title %> mt-0.5<% end_if %>">
                <% if $Link %>
                <li>
                    <a href="$Link" class="font-semibold<% if $Active %> menu-active<% end_if %>"<% if $Active %> aria-current="page"<% end_if %>>
                        <% if $Icon %><i data-lucide="$Icon" class="fdk-icon text-base-content/60" aria-hidden="true"></i><% end_if %>
                        <span class="flex-1 truncate">$Title</span>
                    </a>
                </li>
                <% end_if %>
                <% loop $Items %>
                    <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarEntry %>
                <% end_loop %>
            </ul>
            <% end_if %>
            <% if $Tree %><% with $Tree %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarTree %><% end_with %><% end_if %>
            <% if $Note %><p class="px-3 text-sm text-base-content/50">$Note</p><% end_if %>
        </div>
        <% end_loop %>
    </div>
    <%-- Foot: one flat row, the member (menu upwards) and the suite's apps (FrontdeskAppSwitcher). --%>
    <div class="fdk-sidebar-foot shrink-0 flex items-center gap-1 px-3 py-2 border-t border-base-300">
        <% if $CurrentMember %>
        <details class="dropdown dropdown-top fdk-member-menu flex-1 min-w-0">
            <summary class="btn btn-ghost btn-sm w-full justify-start gap-2 font-normal px-1.5">
                <% with $CurrentMember %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskAvatar Size='sm' %><% end_with %>
                <span class="flex-1 min-w-0 truncate text-left">$MemberName</span>
                <i data-lucide="chevrons-up-down" class="fdk-icon text-base-content/50" aria-hidden="true"></i>
            </summary>
            <ul class="dropdown-content menu menu-sm bg-base-100 border border-base-300 rounded-box shadow-lg z-50 p-1.5">
                <% with $CurrentMember %><li class="menu-title truncate font-normal">$Email</li><% end_with %>
                <% if $Tools %>
                    <li>
                        <details<% if $ToolsOpen %> open<% end_if %>>
                            <summary><i data-lucide="wrench" class="fdk-icon" aria-hidden="true"></i><%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.ADMIN 'Administration' %></summary>
                            <ul>
                                <% loop $Tools %>
                                    <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarEntry %>
                                <% end_loop %>
                            </ul>
                        </details>
                    </li>
                <% end_if %>
                <% if $PreferencesLink %><li><a href="$PreferencesLink.ATT"><i data-lucide="settings" class="fdk-icon" aria-hidden="true"></i><%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.PREFERENCES 'My settings' %></a></li><% end_if %>
                $FooterExtra.RAW
                <li class="fdk-menu-divider" aria-hidden="true"></li>
                <%-- Profile and, beside it, logging out as an icon button. --%>
                <li class="fdk-menu-split">
                    <a href="<% if $ProfileLink %>$ProfileLink.ATT<% else %>profile<% end_if %>" class="flex-1 min-w-0"><i data-lucide="user" class="fdk-icon" aria-hidden="true"></i><%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.PROFILE 'Profile' %></a>
                    <a href="Security/logout" class="fdk-menu-icon-button" title="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.LOGOUT 'Log out' %>" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.LOGOUT 'Log out' %>"><i data-lucide="log-out" class="fdk-icon" aria-hidden="true"></i></a>
                </li>
            </ul>
        </details>
        <% else_if $LoginLink %>
        <a href="$LoginLink.ATT" class="btn btn-primary btn-sm flex-1 min-w-0"><i data-lucide="log-in" class="fdk-icon" aria-hidden="true"></i><%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.LOGIN 'Log in' %></a>
        <% end_if %>
        <% if $FrontdeskAppSwitcher %><% with $FrontdeskAppSwitcher %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskAppSwitcher %><% end_with %><% end_if %>
    </div>
    <%-- End of the sidebar: with view transitions the new page waits for it (Includes/FrontdeskViewTransitions). --%>
    <span id="fdk-sidebar-end" hidden></span>
</nav>
