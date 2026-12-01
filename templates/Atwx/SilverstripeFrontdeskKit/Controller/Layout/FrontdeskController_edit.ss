<div class="fdk-manager">
    <%-- The title in the top bar instead (config topbar); the form has its own buttons. --%>
    <% if $UsesTopbar %><% else %>
    <div class="fdk-page-header">
        <h1 class="fdk-page-title">$Title</h1>
        <div class="fdk-page-actions">
            <a href="javascript:history.back();" class="btn btn-ghost btn-sm"><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.ACTION_BACK '← Back' %></a>
        </div>
    </div>
    <% end_if %>

    <div class="fdk-form-wrap">
        $Form
    </div>
</div>
