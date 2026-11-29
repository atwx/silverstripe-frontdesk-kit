<%-- Description of the current view or report, above the list. --%>
<% if $CurrentListViewDescription %>
<p class="fdk-list-view-description text-sm text-base-content/70 -mt-2 mb-3">$CurrentListViewDescription</p>
<% end_if %>
<% if $NewReportHint %>
<div role="status" class="alert alert-info mb-4 fdk-new-report-hint">
    <i data-lucide="file-plus" class="size-5" aria-hidden="true"></i>
    <span><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.REPORT_NEW_HINT 'New report: filter, search and sort the list, then save it as a report.' %></span>
    <div class="flex gap-2">
        <button type="button" class="btn btn-sm btn-primary" onclick="fdkOpenSaveView()"><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.REPORT_SAVE_AS 'Save as report' %></button>
        <a href="$NewReportCloseLink" class="btn btn-sm btn-ghost"><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.ACTION_CANCEL 'Cancel' %></a>
    </div>
</div>
<% end_if %>
