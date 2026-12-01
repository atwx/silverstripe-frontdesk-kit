<%-- A related record on another record's card (FrontdeskController::compactView()). --%>
<div class="fdk-compact-record">
    <div class="flex items-center justify-between gap-2 mb-1">
        <a href="$ViewLink" class="link link-hover font-medium">$Record.Title</a>
        <% if $EditLink %>
        <%-- The form opens in the modal; saving returns to the record of the card --%>
        <button type="button" class="fdk-compact-edit btn btn-ghost btn-xs" title="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.ACTION_EDIT 'Edit' %>" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.ACTION_EDIT 'Edit' %>: $Record.Title.ATT"
                hx-get="$EditLink.ATT" hx-target="#fdk-modal-content" hx-swap="innerHTML" hx-indicator="#fdk-modal-spinner"
                onclick="document.getElementById('fdk-modal').showModal()"><i data-lucide="pencil" class="size-3.5"></i></button>
        <% end_if %>
    </div>
    <% if $Rows %>
    <% include Atwx\\SilverstripeFrontdeskKit\\Includes\\CardFields Rows=$Rows %>
    <% end_if %>
</div>
