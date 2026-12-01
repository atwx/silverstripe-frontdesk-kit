<%-- A tree in the sidebar (View\FrontdeskSidebarTree, docs/sidebar-tree.md): nested entries,
     open down to the current one. When Enhanced, client/dist/frontdesk-tree.js puts Wunderbaum
     in place of the list (keyboard, quick search; editable: drag and drop, renaming, a context
     menu); the list stays the fallback without JavaScript. Scope: the tree. --%>
<div class="fdk-sidebar-tree"<% if $Enhanced %> data-fdk-tree<% end_if %>>
    <% if $Enhanced %><script type="application/json" data-fdk-tree-config>$ConfigJSON.RAW</script><% end_if %>
    <% if $Count %>
    <ul class="menu fdk-tree-list w-full px-0 gap-0.5" data-fdk-tree-fallback>
        <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarTreeItems Items=$Items %>
    </ul>
    <% end_if %>
    <% if $AddLink %>
    <a href="$AddLink.ATT" class="fdk-tree-add btn btn-ghost btn-sm w-full justify-start gap-2 font-normal text-base-content/70"<% if $AddAttribute %> $AddAttribute<% end_if %>>
        <i data-lucide="plus" class="fdk-icon" aria-hidden="true"></i>$AddTitle
    </a>
    <% end_if %>
    <% if $Enhanced %>
    <link rel="stylesheet" href="$resourceURL('atwx/silverstripe-frontdesk-kit:client/dist/frontdesk-tree.css')">
    <%-- Not deferred: the tree is drawn before the page is first shown (no flicker, also in view transitions). --%>
    <script src="$resourceURL('atwx/silverstripe-frontdesk-kit:client/dist/frontdesk-tree.js')"></script>
    <% end_if %>
</div>
