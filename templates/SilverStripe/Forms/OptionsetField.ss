<%-- Radio buttons in front of their labels; the whole line is clickable. --%>
<div $AttributesHTML('role', 'class') class="$extraClass flex flex-col gap-2">
    <% loop $Options %>
    <label class="fdk-choice flex items-center gap-2 cursor-pointer w-fit<% if $isDisabled %> opacity-60 cursor-not-allowed<% end_if %>" for="$ID">
        <input id="$ID" class="radio" name="$Name" type="radio" value="$Value.ATT"
            <% if $isChecked %>checked<% end_if %>
            <% if $isDisabled %>disabled<% end_if %>
            <% if $Up.Required %>required<% end_if %>>
        <span>$Title</span>
    </label>
    <% end_loop %>
</div>
