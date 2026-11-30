<%-- One vertical tab of Includes/FrontdeskMobileBar ($Leading/$Trailing):
     icon above label, at most one indicator as a corner-overlay badge (mobile
     space is tight) — a 'plain' indicator becomes a neutral badge here, since
     there is no room for muted plain text. --%>
<a href="$Link" class="fdk-mobilebar-item<% if $Active %> fdk-mobilebar-active<% end_if %>"<% if $Active %> aria-current="page"<% end_if %>>
    <span class="relative">
        <i data-lucide="$Icon" class="fdk-icon" aria-hidden="true"></i>
        <% with $Indicators.First %>
            <span class="fdk-mobilebar-badge badge badge-xs<% if $Variant == 'plain' %> badge-neutral<% else %> badge-$Variant<% end_if %>">$Value</span>
        <% end_with %>
    </span>
    <span>$Title</span>
</a>
