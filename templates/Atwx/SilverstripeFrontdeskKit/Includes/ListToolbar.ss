<%-- Compact list toolbar (config filter_panel): search with search area, button "Filter (n)",
     view select, save view, columns; below the filter panel (a drawer on phones). With config
     list_views_style: tabs the views are a row of tabs above, with reports, save view, columns.
     The filter form uses "display: contents", so the view controls (own forms) are not nested in it. --%>
<% if $ListViewsAsTabs %>
<div class="fdk-list-view-tabs flex flex-wrap items-center gap-x-2 gap-y-1 mb-2">
    <nav class="fdk-list-view-tabs-scroll flex flex-nowrap items-center gap-1 overflow-x-auto min-w-0 w-full lg:w-auto lg:flex-1"
         aria-label="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.VIEW 'View' %>">
        <% loop $ListViews %>
        <a href="$Link" class="btn btn-sm shrink-0 whitespace-nowrap<% if $Active %> btn-primary<% else %> btn-ghost<% end_if %>"<% if $Active %> aria-current="page"<% end_if %>>$Title</a>
        <% if $Active && $DeleteLink %>
        <form method="post" action="$DeleteLink" class="inline shrink-0"
              onsubmit="return confirm('<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.VIEW_CONFIRM_DELETE 'Delete this view?' %>')">
            <input type="hidden" name="SecurityID" value="$Top.SecurityTokenValue">
            <button type="submit" class="btn btn-xs btn-ghost" title="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.VIEW_DELETE 'Delete view' %>">✕</button>
        </form>
        <% end_if %>
        <% end_loop %>
    </nav>
    <div class="fdk-list-view-tools flex flex-wrap items-center gap-2 ms-auto">
        <% include Atwx\SilverstripeFrontdeskKit\Includes\ReportsMenu %>
        <% if $CanSaveListViews %>
        <button type="button" class="btn btn-sm btn-ghost" onclick="fdkOpenSaveView()">
            + <%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.VIEW_SAVE 'Save view' %>
        </button>
        <% end_if %>
        <% if $CanChooseColumns %>
            <% include Atwx\SilverstripeFrontdeskKit\Includes\ColumnChoice %>
        <% end_if %>
    </div>
</div>
<% end_if %>
<div class="fdk-list-toolbar flex flex-wrap items-center gap-2 mb-3">
    <form id="fdk-filter-form" class="contents"
          hx-get="$Link"
          hx-target="#fdk-list-region"
          hx-trigger="change[fdkFilterChange(target)], submit, input[fdkFilterInput(target)] delay:400ms"
          hx-sync="this:replace"
          hx-swap="innerHTML"
          hx-push-url="true"
          method="get"
          action="$Link">
        <% loop $FilterHiddenFields %>$Field<% end_loop %>
        <% if $SearchBox %><% with $SearchBox %>
        <div class="fdk-list-search join flex-1 min-w-56 max-w-xl" role="search">
            <input type="search" name="$Name" value="$Value.ATT" class="input input-sm join-item w-full" autocomplete="off"
                   placeholder="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.SEARCH_PLACEHOLDER 'Search' %>"
                   aria-label="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.SEARCH_PLACEHOLDER 'Search' %>">
            <% if $Scopes %>
            <select name="$ScopeName" class="select select-sm join-item w-auto min-w-32 shrink-0"
                    aria-label="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.SEARCH_SCOPE 'Search in' %>">
                <% loop $Scopes %><option value="$Key.ATT"<% if $Selected %> selected<% end_if %>>$Title</option><% end_loop %>
            </select>
            <% end_if %>
        </div>
        <% end_with %><% end_if %>
        <% if $PanelFilters %>
        <button type="button" class="btn btn-sm fdk-filter-button" data-fdk-filter-toggle aria-controls="fdk-filter-panel"
                aria-expanded="<% if $ActiveFilterCount %>true<% else %>false<% end_if %>">
            <i data-lucide="filter" class="size-4" aria-hidden="true"></i>
            $FilterButtonLabel
            <span class="badge badge-sm badge-primary" data-fdk-filter-count<% if not $ActiveFilterCount %> hidden<% end_if %>>$ActiveFilterCount</span>
        </button>
        <div id="fdk-filter-panel" class="fdk-filter-panel basis-full order-last<% if $ActiveFilterCount %> lg-open<% end_if %>"
             aria-label="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.ACTION_FILTER 'Filter' %>">
            <div class="fdk-filter-panel-head flex items-center justify-between mb-2 lg:hidden">
                <span class="font-semibold"><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.ACTION_FILTER 'Filter' %></span>
                <button type="button" class="btn btn-sm btn-ghost" data-fdk-filter-toggle
                        aria-label="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.ACTION_CLOSE 'Close' %>">✕</button>
            </div>
            <div class="fdk-filter-panel-fields">
                <% loop $PanelFilters %>
                <div class="fdk-filter-field" data-fdk-filter-name="$Name.ATT"<% if not $Shown %> hidden<% end_if %>>$FormField.FieldHolder</div>
                <% end_loop %>
                <%-- "+": menu of the filters not shown yet (with a search box when there are many). --%>
                <div class="fdk-filter-add" data-fdk-no-submit x-data="fdkAddFilter()"
                     @keydown.escape.stop="close(true)" @click.outside="close()"<% if not $HiddenPanelFilterCount %> hidden<% end_if %>>
                    <button type="button" class="fdk-filter-add-button" x-ref="button" @click="toggle()"
                            aria-haspopup="menu" :aria-expanded="open ? 'true' : 'false'" aria-controls="fdk-add-filter-menu"
                            aria-label="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.FILTER_MORE 'More filters' %>"
                            title="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.FILTER_MORE 'More filters' %>">
                        <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    </button>
                    <div id="fdk-add-filter-menu" class="fdk-filter-add-menu" x-show="open" x-cloak x-ref="menu" :class="{ 'is-end': alignEnd }">
                        <% if $HiddenPanelFilterCount > 7 %>
                        <input type="search" class="input input-sm w-full" x-model="query" x-ref="query" autocomplete="off"
                               @keydown.enter.prevent="addFirst()" @keydown.down.prevent="focusItem(0)"
                               placeholder="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.FILTER_SEARCH 'Search filters' %>"
                               aria-label="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.FILTER_SEARCH 'Search filters' %>">
                        <% end_if %>
                        <ul role="menu" aria-label="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.FILTER_MORE 'More filters' %>"
                            @keydown.down.prevent="focusItem(1)" @keydown.up.prevent="focusItem(-1)">
                            <% loop $PanelFilters %><% if not $Shown %>
                            <li role="none" data-fdk-add-filter-option="$Name.ATT" x-show="matches(\$el)">
                                <button type="button" role="menuitem" @click="add(\$el.parentElement)">$Label</button>
                            </li>
                            <% end_if %><% end_loop %>
                        </ul>
                        <p class="fdk-filter-add-empty" x-show="!anyMatch()" x-cloak><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.FILTER_NONE_FOUND 'No filter found' %></p>
                    </div>
                </div>
            </div>
        </div>
        <% end_if %>
    </form>
    <% if not $ListViewsAsTabs %>
    <% if $ListViews.Count %>
    <label class="fdk-list-view-select flex items-center gap-2" data-fdk-no-submit>
        <span class="text-sm"><%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.VIEW 'View' %></span>
        <select class="select select-sm w-auto" data-fdk-navigate>
            <% loop $ListViews %><option value="$Link.ATT"<% if $Active %> selected<% end_if %>>$Title</option><% end_loop %>
        </select>
    </label>
    <% if $ActiveListViewEntry.DeleteLink %>
    <form method="post" action="$ActiveListViewEntry.DeleteLink" class="inline"
          onsubmit="return confirm('<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.VIEW_CONFIRM_DELETE 'Delete this view?' %>')">
        <input type="hidden" name="SecurityID" value="$SecurityTokenValue">
        <button type="submit" class="btn btn-sm btn-ghost" title="<%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.VIEW_DELETE 'Delete view' %>">✕</button>
    </form>
    <% end_if %>
    <% end_if %>
    <% include Atwx\\SilverstripeFrontdeskKit\\Includes\\ReportsMenu %>
    <% if $CanSaveListViews %>
    <button type="button" class="btn btn-sm btn-ghost"
            onclick="var d=document.getElementById('fdk-save-view'); var box=d.querySelector('.modal-box'); box.replaceChildren(document.getElementById('fdk-save-view-form').content.cloneNode(true)); box.querySelector('[name=Query]').value=window.location.search.substring(1); d.showModal()">
        + <%t Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController.VIEW_SAVE 'Save view' %>
    </button>
    <% end_if %>
    <% if $CanChooseColumns %>
        <% include Atwx\\SilverstripeFrontdeskKit\\Includes\\ColumnChoice %>
    <% end_if %>
    <% end_if %>
</div>
<div class="fdk-filter-backdrop" data-fdk-filter-toggle hidden></div>
<% include Atwx\\SilverstripeFrontdeskKit\\Includes\\ListViewDescription %>
<% include Atwx\\SilverstripeFrontdeskKit\\Includes\\SaveViewDialog %>
