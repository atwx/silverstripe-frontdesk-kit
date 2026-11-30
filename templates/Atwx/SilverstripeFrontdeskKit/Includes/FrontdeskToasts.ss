<%-- Messages at the bottom right, above everything (FrontdeskToast,
     client/src/js/toasts.js). Place once per page, e.g. right before </body>.
     $PanelTarget (optional): selector of an element that FrontdeskToast::open()
     buttons load their panel into, if the page has one. --%>
<div id="fdk-toasts" class="fdk-toasts" role="status" aria-live="polite" data-toasts="$FrontdeskToasts.ATT"
     <% if $PanelTarget %>data-panel-target="$PanelTarget.ATT"<% end_if %>
     data-label-saved="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskToasts.SAVED 'Saved.' %>"
     data-label-close="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskToasts.CLOSE 'Close' %>"></div>
