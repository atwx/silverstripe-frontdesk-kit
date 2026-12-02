// ─── Date range filter (Filter/DateRangeField_holder) ────────────────────────
// One button shows the range and opens a panel: a period relative to today
// (applied on click) or dates from – to (applied with "Apply" or Enter). The
// values go into the hidden inputs <Name>_Rel, <Name>_From, <Name>_To; a
// change fires "change" on them, which reloads the list (filter form). A
// period and dates exclude each other.

const fdkFormatDate = (iso) => {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
    return m ? `${m[3]}.${m[2]}.${m[1]}` : (iso || '');
};

export const fdkDateRange = () => ({
    open: false,
    alignEnd: false,
    mode: 'dates',
    rel: '',
    from: '',
    to: '',
    draftFrom: '',
    draftTo: '',
    textFrom: 'from {date}',
    textTo: 'to {date}',
    textAny: '',
    hasPeriods: false,

    init() {
        const ds = this.$root.dataset;
        this.rel = ds.rel || '';
        this.from = this.rel ? '' : (ds.from || '');
        this.to = this.rel ? '' : (ds.to || '');
        this.textFrom = ds.textFrom || this.textFrom;
        this.textTo = ds.textTo || this.textTo;
        this.textAny = ds.textAny || '';
        this.hasPeriods = !!this.$refs.rel;
        this.mode = this.hasPeriods && (this.rel || (!this.from && !this.to)) ? 'period' : 'dates';
    },

    periodButton(value) {
        return value
            ? Array.from(this.$root.querySelectorAll('[data-value]')).find((b) => b.dataset.value === value) || null
            : null;
    },

    summary() {
        if (this.rel) {
            const button = this.periodButton(this.rel);
            return button ? button.textContent.trim() : this.rel;
        }
        if (this.from && this.to) {
            return `${fdkFormatDate(this.from)} – ${fdkFormatDate(this.to)}`;
        }
        if (this.from) {
            return this.textFrom.replace('{date}', fdkFormatDate(this.from));
        }
        if (this.to) {
            return this.textTo.replace('{date}', fdkFormatDate(this.to));
        }
        return '';
    },

    hasValue() {
        return !!(this.rel || this.from || this.to);
    },

    toggle() {
        if (this.open) {
            this.close();
            return;
        }
        this.draftFrom = this.from;
        this.draftTo = this.to;
        if (this.rel) {
            // Switching to dates starts from the dates of the chosen period.
            const button = this.periodButton(this.rel);
            this.draftFrom = button ? button.dataset.from || '' : '';
            this.draftTo = button ? button.dataset.to || '' : '';
        }
        this.mode = this.hasPeriods && (this.rel || (!this.from && !this.to)) ? 'period' : 'dates';
        this.open = true;
        this.$nextTick(() => {
            // Opens to the left when it would run out of the window.
            this.alignEnd = false;
            const rect = this.$refs.panel.getBoundingClientRect();
            this.alignEnd = rect.right > document.documentElement.clientWidth - 8;
            const active = this.mode === 'period' ? this.$root.querySelector('.fdk-date-range-periods .is-active') : null;
            (active || (this.mode === 'dates' ? this.$refs.draftFrom : this.$root.querySelector('.fdk-date-range-periods button')))?.focus();
        });
    },

    close(focusButton = false) {
        if (!this.open) {
            return;
        }
        this.open = false;
        if (focusButton) {
            this.$root.querySelector('.fdk-date-range-button')?.focus();
        }
    },

    showDates() {
        this.mode = 'dates';
        this.$nextTick(() => this.$refs.draftFrom?.focus());
    },

    pickPeriod(button) {
        this.set(button.dataset.value || '', '', '');
    },

    applyDates() {
        let from = this.draftFrom || '';
        let to = this.draftTo || '';
        if (from && to && from > to) {
            [from, to] = [to, from];
        }
        this.set('', from, to);
    },

    clear() {
        this.set('', '', '');
    },

    set(rel, from, to) {
        const changed = rel !== this.rel || from !== this.from || to !== this.to;
        this.rel = rel;
        this.from = from;
        this.to = to;
        this.close(true);
        if (changed) {
            // After Alpine has written the hidden inputs.
            this.$nextTick(() => this.$refs.from.dispatchEvent(new Event('change', { bubbles: true })));
        }
    },
});
