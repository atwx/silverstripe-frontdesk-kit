<%-- Checkboxes in front of their labels; the whole line is clickable. --%>
<div $AttributesHTML('role', 'class') class="$extraClass flex flex-col gap-2">
    <% if $Options.Count %>
        <% loop $Options %>
        <label class="fdk-choice flex items-center gap-2 cursor-pointer w-fit<% if $isDisabled %> opacity-60 cursor-not-allowed<% end_if %>" for="$ID">
            <input id="$ID" class="checkbox" name="$Name" type="checkbox" value="$Value.ATT"
                <% if $isChecked %>checked<% end_if %>
                <% if $isDisabled %>disabled<% end_if %>>
            <span>$Title</span>
        </label>
        <% end_loop %>
    <% else %>
        <p class="text-sm text-base-content/60"><%t SilverStripe\\Forms\\CheckboxSetField_ss.NOOPTIONSAVAILABLE 'No options available' %></p>
    <% end_if %>
</div>
