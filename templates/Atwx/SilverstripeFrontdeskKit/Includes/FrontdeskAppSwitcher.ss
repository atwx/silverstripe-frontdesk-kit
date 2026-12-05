<%-- The suite's apps (FrontdeskAppSwitcher, docs/app-switcher.md): the suite's mark as a button,
     opening upwards a list of the apps with logo, name and a short description. Scope:
     $FrontdeskAppSwitcher. --%>
<details class="dropdown dropdown-top fdk-app-switcher">
    <summary class="btn btn-ghost btn-square btn-sm" title="$Title.ATT" aria-label="$Title.ATT">
        <% if $Logo %><img src="$Logo.ATT" alt="" class="size-5"><% else %><i data-lucide="layout-grid" class="fdk-icon" aria-hidden="true"></i><% end_if %>
    </summary>
    <div class="dropdown-content bg-base-100 border border-base-300 rounded-box shadow-lg z-50 p-2">
        <% if $Title %>
        <p class="px-2 pt-1 pb-2 text-xs font-semibold text-base-content/60">
            <%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskAppSwitcher.HEADING 'More from the {suite}' suite=$Title %>
        </p>
        <% end_if %>
        <ul class="flex flex-col gap-0.5">
            <% loop $Apps %>
            <li>
                <% if $Href %><a href="$Href.ATT" target="_blank" rel="noopener" class="fdk-app-switcher-app"><% else %><div class="fdk-app-switcher-app<% if $IsCurrent %> fdk-app-switcher-current<% end_if %>"><% end_if %>
                    <% if $Logo %><img src="$Logo.ATT" alt="" class="size-8 shrink-0"><% else %><span class="size-8 shrink-0"></span><% end_if %>
                    <span class="flex-1 min-w-0">
                        <span class="block text-sm font-semibold">$Title</span>
                        <% if $Description %><span class="block text-xs text-base-content/60 leading-snug">$Description</span><% end_if %>
                    </span>
                    <% if $IsCurrent %>
                    <i data-lucide="check" class="fdk-icon text-primary shrink-0" title="<%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskAppSwitcher.HERE 'You are here' %>" aria-hidden="true"></i>
                    <span class="sr-only"><%t Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskAppSwitcher.HERE 'You are here' %></span>
                    <% end_if %>
                <% if $Href %></a><% else %></div><% end_if %>
            </li>
            <% end_loop %>
        </ul>
    </div>
</details>
