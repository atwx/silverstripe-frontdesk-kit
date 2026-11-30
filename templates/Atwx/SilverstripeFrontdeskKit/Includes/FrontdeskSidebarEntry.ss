<%-- One row of the sidebar (or its "Administration" tools list): entries built
     by Navigation/FrontdeskSidebarEntries::entries(). --%>
<li>
    <a href="$Link"<% if $Active %> class="menu-active" aria-current="page"<% end_if %>>
        <% if $Icon %><i data-lucide="$Icon" class="fdk-icon" aria-hidden="true"></i><% end_if %>
        <span class="flex-1 truncate">$Title</span>
        <% loop $Indicators %>
            <% if $Variant == 'plain' %><span class="text-base-content/50 text-sm tabular-nums">$Value</span>
            <% else %><span class="badge badge-sm badge-$Variant">$Value</span><% end_if %>
        <% end_loop %>
    </a>
</li>
