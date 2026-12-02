<div class="fdk-manager">
<% if $IsHistory %>
    <% include Atwx\\SilverstripeFrontdeskKit\\Includes\\RecordHistory %>
<% else_if $RecordPages %>
    <% include Atwx\\SilverstripeFrontdeskKit\\Includes\\RecordPageView %>
<% else %>
    <%-- Title and actions in the top bar instead (config topbar). --%>
    <% if $UsesTopbar %><% else %>
    <div class="fdk-page-header">
        <h1 class="fdk-page-title">$Title</h1>
        <div class="fdk-page-actions">
            <% include Atwx\\SilverstripeFrontdeskKit\\Includes\\RecordActionButtons %>
            <% loop $ViewActions %>
                <a href="$Link"
                   class="btn btn-sm <% if $Primary %>btn-primary<% else %>btn-ghost<% end_if %><% if $Active %> btn-active<% end_if %>"
                   <% if $Target %>target="$Target"<% end_if %>>$Title</a>
            <% end_loop %>
        </div>
    </div>
    <% end_if %>

    <% include Atwx\\SilverstripeFrontdeskKit\\Includes\\FlashMessage %>

    <% if $Tabs %>
        <% include Atwx\\SilverstripeFrontdeskKit\\Includes\\Tabs %>
    <% end_if %>

    $ViewContent

    <% if $Timeline %>
        <% include Atwx\\SilverstripeFrontdeskKit\\Includes\\Timeline %>
    <% end_if %>

    <% loop $SubControllerData %>
        <% include Atwx\\SilverstripeFrontdeskKit\\Includes\\SubListBlock Title=$Title, Segment=$Segment, Url=$Url %>
    <% end_loop %>
<% end_if %>
</div>

<% include Atwx\\SilverstripeFrontdeskKit\\Includes\\RecordActionDialogs %>

<!-- Edit modal: content loaded via HTMX -->
<dialog id="fdk-modal" class="modal">
    <div class="modal-box relative w-11/12 max-w-3xl">
        <span id="fdk-modal-spinner" class="fdk-modal-spinner htmx-indicator loading loading-spinner loading-md"></span>
        <div id="fdk-modal-content"></div>
    </div>
    <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>

<!-- Delete confirm modal -->
<dialog id="fdk-delete-modal" class="modal">
    <div class="modal-box">
        <h3 class="font-bold text-lg"><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.CONFIRM_DELETE 'Are you sure you want to delete this record?' %></h3>
        <div class="modal-action">
            <button id="fdk-delete-confirm"
                    class="btn btn-error"
                    hx-delete=""
                    hx-target=""
                    hx-swap="outerHTML"
                    onclick="document.getElementById('fdk-delete-modal').close()">
                <%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.ACTION_DELETE 'Delete' %>
            </button>
            <form method="dialog"><button class="btn"><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.ACTION_CANCEL 'Cancel' %></button></form>
        </div>
    </div>
</dialog>

<script>
function fdkOpenDelete(btn) {
    var modal = document.getElementById('fdk-delete-modal');
    var confirm = document.getElementById('fdk-delete-confirm');
    var rowId = btn.dataset.rowId;
    confirm.setAttribute('hx-delete', btn.dataset.deleteUrl);
    confirm.setAttribute('hx-target', '#fdk-row-' + rowId);
    if (window.htmx) { htmx.process(confirm); }
    modal.showModal();
}
</script>
