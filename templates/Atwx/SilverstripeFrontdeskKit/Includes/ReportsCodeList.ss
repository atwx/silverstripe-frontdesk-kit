<%-- Reports defined in code that were not imported (reports page, below the list). --%>
<section class="fdk-code-reports mt-8">
    <h2 class="text-lg font-semibold mb-1"><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.REPORTS_CODE 'Built-in reports' %></h2>
    <p class="text-sm text-base-content/70 mb-3"><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.REPORTS_CODE_HINT 'Defined by the application; they cannot be changed here. Save one as a report of your own to change it.' %></p>
    <div class="overflow-x-auto">
        <table class="table table-sm">
            <thead><tr>
                <th><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.VIEW_TITLE 'Name' %></th>
                <th><%t Atwx\SilverstripeFrontdeskKit\Controller\ReportsController.COLUMN_LIST 'List' %></th>
                <th><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.VIEW_REPORT_GROUP 'Group' %></th>
                <th><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.VIEW_DESCRIPTION 'Description' %></th>
            </tr></thead>
            <tbody>
            <% loop $CodeReports %>
                <tr><td><a href="$Link" class="link link-primary">$Title</a></td><td>$List</td><td>$Group</td><td>$Description</td></tr>
            <% end_loop %>
            </tbody>
        </table>
    </div>
</section>
