<%-- "New report" (ReportsController::new()): the lists to start a report from. --%>
<div class="fdk-report-new">
    <p class="mb-3 text-base-content/70"><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.REPORT_NEW_CHOOSE 'Which list should the report show? There you filter, search and sort, then save it as a report.' %></p>
    <% if $Lists.Count %>
    <ul class="menu bg-base-100 rounded-box w-full max-w-md">
        <% loop $Lists %><li><a href="$Link">$Title</a></li><% end_loop %>
    </ul>
    <% else %>
    <p><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.REPORT_NEW_NONE 'There is no list you can save reports of.' %></p>
    <% end_if %>
</div>
