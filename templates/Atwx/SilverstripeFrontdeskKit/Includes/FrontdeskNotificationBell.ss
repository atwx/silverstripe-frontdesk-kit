<%-- The bell with the number of unread notifications (docs/sidebar.md): in the sidebar next to
     the search field (or in the head without one) and in the phone header, when the shell's
     $Notifications is set. Scope: ArrayData{Link, Count, Active}. --%>
<a href="$Link.ATT" class="fdk-notification-bell btn btn-ghost btn-sm btn-square relative<% if $Active %> btn-active<% end_if %>"
   title="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskNotificationBell.TITLE 'Notifications' %>"
   aria-label="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskNotificationBell.LABEL 'Notifications: {count} unread' count=$Count %>"<% if $Active %> aria-current="page"<% end_if %>>
    <i data-lucide="bell" class="fdk-icon" aria-hidden="true"></i>
    <% if $Count %><span class="badge badge-primary badge-xs absolute -top-1 -right-1 tabular-nums">$Count</span><% end_if %>
</a>
