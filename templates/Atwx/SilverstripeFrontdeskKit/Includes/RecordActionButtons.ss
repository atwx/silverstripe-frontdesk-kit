<%-- Buttons of the record header that open the record action dialogs (those of the "⋯" menu are in
     RecordMoreMenu, those bound to a page in layout 'tabs' above the page, those of sub-lists in their head). --%>
<% loop $RecordActions %><% if $InHeader %>
    <button type="button" class="btn btn-sm btn-primary"
            onclick="document.getElementById('fdk-record-action-$Name').showModal()">$Label</button>
<% end_if %><% end_loop %>
<% include Atwx\\SilverstripeFrontdeskKit\\Includes\\RecordMoreMenu %>
