<%-- Login with several authenticators: the first form (email and password), then
     one "or" and every further login option (FriendlyTeam, Google, ...) one below
     the other, no tabs. --%>
<% loop $Forms %>
    <% if $IsFirst %>
        $forTemplate
    <% else %>
        <% if $Pos == 2 %>
            <div class="divider text-sm text-base-content/50 my-6"><%t Atwx\SilverstripeFrontdeskKit\Security\FrontdeskSecurityExtension.OR 'or' %></div>
        <% else %>
            <div class="mt-3"></div>
        <% end_if %>
        $forTemplate
    <% end_if %>
<% end_loop %>
