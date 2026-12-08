<%-- One row of the sidebar (or its "Administration" tools list): entries built
     by Navigation/FrontdeskSidebarEntries::entries(). $External: opens in a
     new tab, with a small external-link icon after the title so it is clear
     before clicking that the entry leaves the app. $Marker: a quiet icon
     after the title with its meaning as tooltip (e.g. "waiting"). $Hotkey: its keyboard
     shortcut (docs/hotkeys.md). --%>
<li>
    <a href="$Link"<% if $Hotkey %> data-fdk-hotkey="$Hotkey.ATT" data-fdk-hotkey-label="$Title.ATT"<% end_if %><% if $External %> target="_blank" rel="noopener"<% end_if %><% if $Active %> class="menu-active" aria-current="page"<% end_if %>>
        <% if $Icon %><i data-lucide="$Icon" class="fdk-icon text-$IconColor" aria-hidden="true"></i><% end_if %>
        <span class="flex-1 truncate">$Title</span>
        <% if $External %><i data-lucide="external-link" class="fdk-icon fdk-icon-external text-base-content/40" aria-hidden="true"></i><% end_if %>
        <% if $Marker %><% with $Marker %><i data-lucide="$Icon" class="fdk-icon text-base-content/40" title="$Title.ATT" aria-label="$Title.ATT"></i><% end_with %><% end_if %>
        <% loop $Indicators %>
            <% if $Variant == 'plain' %><span class="text-base-content/50 text-sm tabular-nums">$Value</span>
            <% else %><span class="badge badge-sm badge-$Variant">$Value</span><% end_if %>
        <% end_loop %>
    </a>
</li>
