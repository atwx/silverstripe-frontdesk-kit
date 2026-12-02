<%-- Date range filter as one control: the button shows the range and opens a panel with a
     switch between periods (relative to today) and dates from – to. The values are in the
     hidden inputs; the panel itself never reloads the list (data-fdk-no-submit), a choice
     fires "change" on the hidden inputs (fdkDateRange in main.js). --%>
<div id="$HolderID" class="$extraClass"
     x-data="fdkDateRange()"
     data-rel="$PeriodValue.ATT" data-from="$FromValue.ATT" data-to="$ToValue.ATT"
     data-text-from="$FromDateText.ATT" data-text-to="$ToDateText.ATT"
     data-text-any="<%t Atwx\SilverstripeFrontdeskKit\Filter\DateRangeFilter.ANY 'Any time' %>"
     @keydown.escape.stop="close(true)"
     @click.outside="close()">
    <label class="fdk-date-range-label" for="{$HolderID}_Button">$Title</label>
    <% if $PeriodField %><input type="hidden" name="$PeriodField.Name.ATT" value="$PeriodValue.ATT" x-ref="rel" :value="rel"><% end_if %>
    <input type="hidden" name="$FromField.Name.ATT" value="$FromValue.ATT" x-ref="from" :value="from">
    <input type="hidden" name="$ToField.Name.ATT" value="$ToValue.ATT" x-ref="to" :value="to">
    <div class="fdk-date-range-control">
        <button type="button" id="{$HolderID}_Button" class="fdk-date-range-button" :class="{ 'has-value': hasValue() }" data-fdk-autofocus
                aria-haspopup="dialog" aria-controls="{$HolderID}_Panel" :aria-expanded="open ? 'true' : 'false'"
                @click="toggle()">
            <i data-lucide="calendar-days" class="size-4 shrink-0 opacity-60" aria-hidden="true"></i>
            <span class="fdk-date-range-text" :class="{ 'is-empty': !summary() }"
                  x-text="summary() || textAny"><%t Atwx\SilverstripeFrontdeskKit\Filter\DateRangeFilter.ANY 'Any time' %></span>
        </button>
        <button type="button" class="fdk-field-clear" x-show="hasValue()" x-cloak @click="clear()"
                aria-label="<%t Atwx\SilverstripeFrontdeskKit\Filter\DateRangeFilter.CLEAR 'Clear' %>"
                title="<%t Atwx\SilverstripeFrontdeskKit\Filter\DateRangeFilter.CLEAR 'Clear' %>"><% include Atwx\\SilverstripeFrontdeskKit\\Includes\\ClearIcon %></button>
        <span class="fdk-field-chevron" :class="{ 'fdk-open': open }" aria-hidden="true"><% include Atwx\\SilverstripeFrontdeskKit\\Includes\\Chevron %></span>
    </div>
    <div id="{$HolderID}_Panel" class="fdk-date-range-panel" role="dialog" aria-label="$Title.ATT"
         x-show="open" x-cloak x-ref="panel" data-fdk-no-submit
         :class="{ 'is-end': alignEnd }"
         @keydown.enter.prevent="mode === 'dates' && applyDates()">
        <% if $PeriodField %>
        <div class="fdk-date-range-switch join" role="group">
            <button type="button" class="btn btn-xs join-item" :class="mode === 'period' ? 'btn-primary' : 'btn-ghost'"
                    :aria-pressed="mode === 'period' ? 'true' : 'false'" @click="mode = 'period'"><%t Atwx\SilverstripeFrontdeskKit\Filter\DateRangeFilter.PERIOD 'Period' %></button>
            <button type="button" class="btn btn-xs join-item" :class="mode === 'dates' ? 'btn-primary' : 'btn-ghost'"
                    :aria-pressed="mode === 'dates' ? 'true' : 'false'" @click="showDates()"><%t Atwx\SilverstripeFrontdeskKit\Filter\DateRangeFilter.FIXED_DATES 'Dates' %></button>
        </div>
        <ul class="fdk-date-range-periods" x-show="mode === 'period'">
            <% loop $PeriodOptions %>
            <li><button type="button" data-value="$Value.ATT" data-from="$From.ATT" data-to="$To.ATT"
                        :class="{ 'is-active': rel === \$el.dataset.value }"
                        @click="pickPeriod(\$el)">$Label</button></li>
            <% end_loop %>
        </ul>
        <% end_if %>
        <div class="fdk-date-range-dates" x-show="mode === 'dates'"<% if $PeriodField %> x-cloak<% end_if %>>
            <div class="fdk-date-range-inputs">
                <label class="fdk-date-range-part">
                    <span>$FromField.Title</span>
                    <input type="date" class="input input-sm" x-model="draftFrom" :max="draftTo || null" x-ref="draftFrom">
                </label>
                <span class="fdk-date-range-dash" aria-hidden="true">–</span>
                <label class="fdk-date-range-part">
                    <span>$ToField.Title</span>
                    <input type="date" class="input input-sm" x-model="draftTo" :min="draftFrom || null">
                </label>
            </div>
            <div class="fdk-date-range-actions">
                <button type="button" class="btn btn-sm btn-ghost" @click="close(true)"><%t Atwx\SilverstripeFrontdeskKit\Filter\DateRangeFilter.CANCEL 'Cancel' %></button>
                <button type="button" class="btn btn-sm btn-primary" @click="applyDates()"><%t Atwx\SilverstripeFrontdeskKit\Filter\DateRangeFilter.APPLY 'Apply' %></button>
            </div>
        </div>
    </div>
</div>
