<%-- Actions of the record bound to this sub-list (FrontdeskSubController::ParentSublistActions()):
     record actions open their dialog on the record page, links lead away. --%>
<% loop $Actions %>
    <% if $IsRecordAction %>
    <button type="button" class="btn btn-sm btn-primary fdk-sublist-action"
            onclick="document.getElementById('fdk-record-action-$Name').showModal()">$Label</button>
    <% else %>
    <a href="$Link" class="btn btn-sm btn-ghost fdk-sublist-action"<% if $Target %> target="$Target"<% end_if %>>$Label</a>
    <% end_if %>
<% end_loop %>
