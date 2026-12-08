<%-- One vertical tab of Includes/FrontdeskMobileBar ($Leading/$Trailing):
     icon above label, at most one indicator as a corner-overlay badge (mobile
     space is tight) — a 'plain' indicator becomes a neutral badge here, since
     there is no room for muted plain text. --%>
<a href="$Link"<% if $Hotkey %> data-fdk-hotkey="$Hotkey.ATT" data-fdk-hotkey-label="$Title.ATT"<% end_if %><% if $External %> target="_blank" rel="noopener"<% end_if %> class="fdk-mobilebar-item<% if $Active %> fdk-mobilebar-active<% end_if %>"<% if $Active %> aria-current="page"<% end_if %>>
    <span class="relative">
        <i data-lucide="$Icon" class="fdk-icon text-$IconColor" aria-hidden="true"></i>
        <% with $Indicators.First %>
            <span class="fdk-mobilebar-badge badge badge-xs<% if $Variant == 'plain' %> badge-neutral<% else %> badge-$Variant<% end_if %>">$Value</span>
        <% end_with %>
    </span>
    <span>$Title<% if $External %> <i data-lucide="external-link" class="fdk-icon fdk-icon-external text-base-content/40" aria-hidden="true"></i><% end_if %></span>
</a>
