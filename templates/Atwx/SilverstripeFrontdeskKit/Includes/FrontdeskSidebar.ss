<%-- The kit's sidebar navigation: a fixed-width shell with a scrollable middle
     section and a fixed header/footer. See docs/sidebar.md.
     $Icon: HTML slot, a small fixed app icon (links home), shown to the left
       of $Switcher when a Switcher is set — the switcher replaces $Brand's
       text, not the app's own icon.
     $Brand: HTML slot, shown only if $Switcher is not set (plain logo+appname).
     $Switcher: optional FrontdeskSidebarSwitcher, replaces $Brand in the header.
     Includes/FrontdeskSidebarHeadExtra: slot on the right of the head (e.g. a
       notification bell); empty here, override it in the app.
     $Search: optional ArrayData{Action, Placeholder, Label}, a search field
       below the head (Includes/FrontdeskSearchField, GET, parameter q);
       Includes/FrontdeskSidebarSearchExtra: slot on its right (e.g. a bell).
     $Sections: ArrayList of ArrayData{Title, Link, Icon, Active, Switcher,
       Items, Note, Tight, Key}: with a Link the title is the section's first row
       (bold, its own Icon, active like an entry), without one a small
       heading; Note: muted text below; Tight: less space after it; Key:
       data-fdk-section, for the app's scripts.
     $Tools + $ToolsOpen: collapsible "Administration" block near the bottom.
     $CurrentMember, $MemberName, $FooterExtra: footer avatar + member menu;
     $PreferencesLink: the member's settings page (no entry without it). --%>
<nav class="fdk-sidebar flex flex-col h-full bg-base-100 border-r border-base-300" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.NAVIGATION 'Navigation' %>">
    <div class="fdk-sidebar-head shrink-0 flex items-center gap-2 pl-5 pr-3 pt-4 pb-2">
        <% if $Switcher %>
            <% if $Icon %><a href="/" class="shrink-0 flex items-center" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.HOME 'Home' %>">$Icon.RAW</a><% end_if %>
            <div class="flex-1 min-w-0">
                <% with $Switcher %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarSwitcher %><% end_with %>
            </div>
        <% else_if $Brand %>
            $Brand.RAW
        <% end_if %>
        <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarHeadExtra %>
    </div>
    <% if $Search %>
    <div class="fdk-sidebar-search shrink-0 flex items-center gap-1 px-3 pb-2">
        <% with $Search %>
        <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSearchField SearchAction=$Action, SearchPlaceholder=$Placeholder, SearchLabel=$Label, SearchClass='flex-1 min-w-0' %>
        <% end_with %>
        <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarSearchExtra %>
    </div>
    <% end_if %>
    <div class="flex-1 min-h-0 overflow-y-auto px-3 pb-3">
        <% loop $Sections %>
        <div class="<% if $Tight %>mb-2<% else %>mb-4<% end_if %>"<% if $Key %> data-fdk-section="$Key.ATT"<% end_if %>>
            <% if $Switcher %>
                <% with $Switcher %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarSwitcher %><% end_with %>
            <% end_if %>
            <% if $Link %><% else_if $Title %>
                <p class="px-3 py-1 text-sm font-semibold text-base-content/60">$Title</p>
            <% end_if %>
            <% if $Items || $Link %>
            <ul class="menu w-full gap-0.5<% if $Link %><% else_if $Title %> mt-0.5<% end_if %>">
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
            <% if $Note %><p class="px-3 text-sm text-base-content/50">$Note</p><% end_if %>
        </div>
        <% end_loop %>
    </div>
    <div class="shrink-0 px-3 pb-4 pt-2 border-t border-base-300">
        <% if $CurrentMember %>
        <div class="dropdown dropdown-top w-full">
            <div tabindex="0" role="button" class="btn btn-ghost w-full justify-start gap-2 font-normal">
                <% with $CurrentMember %><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskAvatar Size='md' %><% end_with %>
                <span class="truncate">$MemberName</span>
            </div>
            <ul tabindex="0" class="dropdown-content menu bg-base-100 border border-base-300 rounded-box shadow-lg z-50 w-56 p-2 mb-1">
                <% if $Tools %>
                    <li>
                        <details<% if $ToolsOpen %> open<% end_if %>>
                            <summary><%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.ADMIN 'Administration' %></summary>
                            <ul>
                                <% loop $Tools %>
                                    <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarEntry %>
                                <% end_loop %>
                            </ul>
                        </details>
                    </li>
                <% end_if %>
                <li><a href="profile"><%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.PROFILE 'Profile' %></a></li>
                <% if $PreferencesLink %><li><a href="$PreferencesLink.ATT"><%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.PREFERENCES 'My settings' %></a></li><% end_if %>
                $FooterExtra.RAW
                <li><a href="Security/logout"><%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar.LOGOUT 'Log out' %></a></li>
            </ul>
        </div>
        <% end_if %>
    </div>
</nav>
