<%-- Mobile tab bar (below lg). $Leading/$Trailing: entries per
     Navigation/FrontdeskSidebarEntries::entries(), rendered as vertical tabs.
     $CenterAction: optional raw HTML slot (e.g. a quick-capture button),
     rendered as-is between $Leading and the "More" dropdown. $More +
     $MoreActive: a "More" dropdown of further entries. See docs/mobilebar.md. --%>
<nav class="fdk-mobilebar lg:hidden bg-base-100 border-t border-base-300" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskMobileBar.LABEL 'Quick navigation' %>">
    <% loop $Leading %>
        <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskMobileBarTab %>
    <% end_loop %>
    <% if $CenterAction %>
    <div class="fdk-mobilebar-item">
        $CenterAction.RAW
    </div>
    <% end_if %>
    <% if $More %>
    <div class="dropdown dropdown-top dropdown-center fdk-mobilebar-item">
        <div tabindex="0" role="button" class="fdk-mobilebar-button<% if $MoreActive %> fdk-mobilebar-active<% end_if %>" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskMobileBar.MORE 'More views' %>">
            <i data-lucide="ellipsis" class="fdk-icon" aria-hidden="true"></i>
            <span><%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskMobileBar.MORE_SHORT 'More' %></span>
        </div>
        <ul tabindex="0" class="dropdown-content menu menu-lg bg-base-100 border border-base-300 rounded-box shadow-lg z-50 w-56 p-2 mb-2">
            <% loop $More %>
                <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarEntry %>
            <% end_loop %>
        </ul>
    </div>
    <% end_if %>
    <% loop $Trailing %>
        <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskMobileBarTab %>
    <% end_loop %>
</nav>
