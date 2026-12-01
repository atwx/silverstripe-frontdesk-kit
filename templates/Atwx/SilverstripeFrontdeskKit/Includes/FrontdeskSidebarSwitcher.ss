<%-- Big-button "current area, switchable" dropdown: the sidebar header
     ($Switcher, replacing $Brand) or a section's own switcher. A details/summary
     dropdown (like RecordSwitcherMenu's compact variant) so data-fdk-switcher-search
     (main.js) resets and focuses the search box on open, and Enter/Escape work
     the same way. Ends in "chevrons-up-down" rather than the shared Chevron
     include — a distinct "switch between areas" affordance, not a plain
     expand/collapse indicator. See src/View/FrontdeskSidebarSwitcher.php and
     docs/sidebar.md. --%>
<details class="dropdown fdk-sidebar-switcher w-full"<% if $Options.Count > 1 && $IsSearchable %> data-fdk-switcher-search<% end_if %>>
    <summary class="btn btn-ghost w-full justify-start gap-2 font-normal<% if $ProductName %> fdk-switcher-with-product<% end_if %>">
        <% if $Icon %><i data-lucide="$Icon" class="fdk-icon text-$IconColor" aria-hidden="true"></i><% end_if %>
        <% if $ProductName %>
        <span class="fdk-switcher-lines flex-1 min-w-0 text-left">
            <span class="fdk-sidebar-product"<% if $ProductColor %> style="color: $ProductColor.ATT"<% end_if %>>$ProductName</span>
            <span class="truncate">$ActiveTitle</span>
        </span>
        <% else %>
        <span class="flex-1 min-w-0 truncate text-left">$ActiveTitle</span>
        <% end_if %>
        <i data-lucide="chevrons-up-down" class="fdk-icon text-base-content/50" aria-hidden="true"></i>
    </summary>
    <div class="dropdown-content bg-base-100 border border-base-300 rounded-box shadow-lg z-50 w-full min-w-64 p-2">
        <% if $MenuLinks %>
        <ul class="menu w-full p-0 ms-0 ps-0 before:hidden border-b border-base-200 mb-1 pb-1">
            <% if $MenuTitle %><li class="menu-title min-w-0 whitespace-normal break-words">$MenuTitle</li><% end_if %>
            <% loop $MenuLinks %>
            <li><a href="$Link.ATT"><% if $Icon %><i data-lucide="$Icon.ATT" class="fdk-icon text-base-content/60" aria-hidden="true"></i><% end_if %>$Title</a></li>
            <% end_loop %>
        </ul>
        <% end_if %>
        <% if $Options.Count > 1 && $IsSearchable %>
            <input type="search" class="input input-sm w-full mb-1" autocomplete="off"
                   placeholder="<%t Atwx\SilverstripeFrontdeskKit\View\RecordSwitcher.SEARCH 'Search' %>"
                   aria-label="<%t Atwx\SilverstripeFrontdeskKit\View\RecordSwitcher.SEARCH 'Search' %>">
            <ul class="menu w-full p-0 ms-0 ps-0 before:hidden max-h-80 overflow-y-auto flex-nowrap">
                <% loop $Options %>
                <li data-search="$SearchText.ATT"><a href="$Link"<% if $Active %> class="menu-active" aria-current="page"<% end_if %>>$Title</a></li>
                <% end_loop %>
            </ul>
            <p class="fdk-switcher-empty px-3 py-2 text-sm opacity-60" hidden><%t Atwx\SilverstripeFrontdeskKit\View\RecordSwitcher.NO_MATCH 'No matches' %></p>
        <% else_if $Options.Count > 1 %>
            <ul class="menu w-full p-0 ms-0 ps-0 before:hidden max-h-80 overflow-y-auto flex-nowrap">
                <% loop $Options %>
                <li><a href="$Link"<% if $Active %> class="menu-active" aria-current="page"<% end_if %>>$Title</a></li>
                <% end_loop %>
            </ul>
        <% else %>
            <p class="px-3 py-2 font-medium">$ActiveTitle</p>
        <% end_if %>
        <% if $AddLink || $ManageLink %>
        <ul class="menu w-full p-0 ms-0 ps-0 before:hidden border-t border-base-200 mt-1 pt-1">
            <% if $AddLink %><li><a href="$AddLink">$AddTitle</a></li><% end_if %>
            <% if $ManageLink %><li><a href="$ManageLink">$ManageTitle</a></li><% end_if %>
        </ul>
        <% end_if %>
    </div>
</details>
