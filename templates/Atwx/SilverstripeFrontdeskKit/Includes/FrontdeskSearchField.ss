<%-- A search field with a magnifier: a GET form (docs/search-field.md). Parameters, all prefixed
     with "Search" so a missing one never takes a field of the page:
     $SearchAction (required): where it is sent. $SearchName: the parameter (default q).
     $SearchValue: what is searched for now. $SearchPlaceholder, $SearchLabel (default: the placeholder).
     $SearchHidden: more parameters, an ArrayList of {Name, Value} (hidden fields).
     $SearchSize: 'sm' (default) or 'md'. $SearchAutofocus: focus on load. $SearchClass: on the form. --%>
<form action="$SearchAction.ATT" method="get" role="search" class="fdk-search-field<% if $SearchClass %> $SearchClass.ATT<% end_if %>">
    <label class="input<% if $SearchSize == 'md' %><% else %> input-sm<% end_if %> w-full">
        <i data-lucide="search" class="fdk-icon opacity-50" aria-hidden="true"></i>
        <input type="search" name="<% if $SearchName %>$SearchName.ATT<% else %>q<% end_if %>" value="$SearchValue.ATT"
               class="grow min-w-0" autocomplete="off" placeholder="$SearchPlaceholder.ATT"
               aria-label="<% if $SearchLabel %>$SearchLabel.ATT<% else %>$SearchPlaceholder.ATT<% end_if %>"<% if $SearchAutofocus %> autofocus<% end_if %>>
    </label>
    <% if $SearchHidden %><% loop $SearchHidden %><input type="hidden" name="$Name.ATT" value="$Value.ATT"><% end_loop %><% end_if %>
</form>
