<%-- The kit's topbar: title (or $Topbar.Lead), a segmented view switch, a
     client-side filter or server-side search, $Extra (app-specific controls,
     e.g. a date-nav widget) and view-specific $Actions. See src/View/FrontdeskTopbar.php
     and docs/topbar.md. Never hidden by .fdk-focus (see FullscreenButton). --%>
<header class="fdk-topbar bg-base-100 border-b border-base-300" data-topbar>
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 px-4 py-1.5 min-h-12">
        <% if $Topbar.Lead %>
            <div class="fdk-topbar-title flex-1 min-w-0 flex flex-wrap items-center gap-2 text-sm">$Topbar.Lead.RAW</div>
        <% else %>
            <h1 class="fdk-topbar-title flex-1 min-w-0 truncate text-lg font-semibold">
                <% if $Topbar.Title %>$Topbar.Title<% else %>$Title<% end_if %><% if $Topbar.Note %> <span class="font-normal text-base-content/50">$Topbar.Note</span><% end_if %>
            </h1>
        <% end_if %>
        <div class="flex flex-wrap items-center justify-end gap-1.5 ml-auto">
            <% with $Topbar %>
                <% if $Views %>
                    <div class="join" role="group" aria-label="<%t Atwx\SilverstripeFrontdeskKit\View\FrontdeskTopbar.VIEW 'View' %>">
                        <% loop $Views %><a href="$Link" class="btn btn-sm join-item<% if $Active %> btn-primary<% end_if %>"<% if $Active %> aria-current="true"<% end_if %>>$Title</a><% end_loop %>
                    </div>
                <% end_if %>
                $Extra.RAW
                <% if $Search %><% with $Search %>
                    <button type="button" class="fdk-topbar-search btn btn-sm btn-square relative<% if $IsActive %> btn-active text-primary<% else %> btn-ghost<% end_if %>" data-topbar-toggle="search"
                            aria-expanded="false" aria-label="<%t Atwx\SilverstripeFrontdeskKit\View\FrontdeskTopbar.SEARCH 'Search' %>" title="<%t Atwx\SilverstripeFrontdeskKit\View\FrontdeskTopbar.SEARCH 'Search' %>">
                        <% if $IsActive %><span class="absolute top-1 right-1 size-1.5 rounded-full bg-primary" aria-hidden="true"></span><% end_if %>
                        <i data-lucide="search" class="size-4" aria-hidden="true"></i>
                    </button>
                <% end_with %><% end_if %>
                $Actions.RAW
            <% end_with %>
            <%-- The page's own actions of a kit list or detail page (FrontdeskController.topbar). --%>
            <% if $TopbarPageActions == 'list' %>
                <% include Atwx\SilverstripeFrontdeskKit\Includes\PageActions %>
            <% else_if $TopbarPageActions == 'view' %>
                <% include Atwx\SilverstripeFrontdeskKit\Includes\RecordActionButtons %>
                <% loop $ViewActions %><a href="$Link" class="btn btn-sm<% if $Primary %> btn-primary<% else %> btn-ghost<% end_if %>"<% if $Target %> target="$Target"<% end_if %>>$Title</a><% end_loop %>
            <% end_if %>
            <% include Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskFullscreenButton %>
        </div>
    </div>
    <% with $Topbar %>
        $Panels.RAW
        <% if $Search %><% with $Search %>
            <div class="border-t border-base-200 px-4 py-2" data-topbar-panel="search" hidden>
                <% if $IsFilter %>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <input type="search" class="input input-sm w-full sm:w-80" data-topbar-filter autocomplete="off"
                               placeholder="$Placeholder.ATT" aria-label="<%t Atwx\SilverstripeFrontdeskKit\View\FrontdeskTopbar.SEARCH 'Search' %>">
                        <span class="text-sm text-base-content/50" data-filter-empty hidden><%t Atwx\SilverstripeFrontdeskKit\View\FrontdeskTopbar.NO_MATCH 'Nothing matches.' %></span>
                    </div>
                <% else %>
                    <form method="get" action="$Action" class="flex flex-wrap items-center justify-end gap-2" role="search">
                        <% loop $Hidden %><input type="hidden" name="$Name.ATT" value="$Value.ATT"><% end_loop %>
                        <input type="search" name="q" value="$Query.ATT" class="input input-sm w-full sm:w-64" autocomplete="off"
                               onchange="this.form.requestSubmit()" placeholder="$Placeholder.ATT" aria-label="<%t Atwx\SilverstripeFrontdeskKit\View\FrontdeskTopbar.SEARCH 'Search' %>">
                        $Fields
                        <% if $ResetLink %><a href="$ResetLink" class="btn btn-sm btn-ghost"><%t Atwx\SilverstripeFrontdeskKit\View\FrontdeskTopbar.RESET 'Reset' %></a><% end_if %>
                    </form>
                <% end_if %>
            </div>
        <% end_with %><% end_if %>
    <% end_with %>
</header>
