<%-- The nodes of Includes/FrontdeskSidebarTree (only the <li>s; the caller wraps them). --%>
<% loop $Items %>
    <li>
        <% if $Children %>
            <details<% if $InPath %> open<% end_if %>>
                <summary class="<% if $Current %>menu-active<% end_if %>"><a href="$Link.ATT" class="flex-1 min-w-0"<% if $Current %> aria-current="page"<% end_if %>><% if $Icon %><i class="fdk-tree-icon fdk-tree-icon-$Icon" aria-hidden="true"></i><% end_if %>$Title</a></summary>
                <ul><% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarTreeItems Items=$Children %></ul>
            </details>
        <% else %>
            <a href="$Link.ATT"<% if $Current %> class="menu-active" aria-current="page"<% end_if %>><% if $Icon %><i class="fdk-tree-icon fdk-tree-icon-$Icon" aria-hidden="true"></i><% end_if %>$Title</a>
        <% end_if %>
    </li>
<% end_loop %>
