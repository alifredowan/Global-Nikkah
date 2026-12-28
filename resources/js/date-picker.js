import Alpine from 'alpinejs';

const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

function parseDate(value) {
    const parts = (value ?? '').match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
    if (!parts) {
        return null;
    }

    const [day, month, year] = parts.slice(1).map(Number);
    const date = new Date(year, month - 1, day);

    return date.getFullYear() === year && date.getMonth() === month - 1 && date.getDate() === day ? date : null;
}

function formatDate(date) {
    return [String(date.getDate()).padStart(2, '0'), String(date.getMonth() + 1).padStart(2, '0'), date.getFullYear()].join('/');
}

/**
 * Calendar for a dd/mm/yyyy text field. Ages are in years and limit the dates offered.
 */
export function datePicker({ minAge, maxAge, startAge }) {
    const now = new Date();
    const yearsAgo = (years) => new Date(now.getFullYear() - years, now.getMonth(), now.getDate());
    const min = yearsAgo(maxAge);
    const max = yearsAgo(minAge);
    // Kept here because $root is lost once Alpine replaces the day button that was pressed.
    let root = null;

    return {
        value: '',
        open: false,
        year: now.getFullYear() - startAge,
        month: now.getMonth(),
        months: MONTHS,
        years: Array.from({ length: max.getFullYear() - min.getFullYear() + 1 }, (_, index) => max.getFullYear() - index),
        // A phone keyboard would cover the calendar, so touch screens only get the calendar.
        touch: window.matchMedia('(pointer: coarse)').matches,

        init() {
            root = this.$root;
            this.$watch('value', () => this.showValue());
            this.$watch('year', () => this.keepInRange());
            this.$watch('month', () => this.keepInRange());
        },

        get days() {
            const leading = (new Date(this.year, this.month, 1).getDay() + 6) % 7;
            const count = new Date(this.year, this.month + 1, 0).getDate();

            return [...Array(leading).fill(null), ...Array.from({ length: count }, (_, index) => index + 1)];
        },

        get canGoBack() {
            return new Date(this.year, this.month, 0) >= min;
        },

        get canGoForward() {
            return new Date(this.year, this.month + 1, 1) <= max;
        },

        // The day reached first with the keyboard.
        get tabDay() {
            return this.days.find((day) => this.isSelected(day)) ?? this.days.find((day) => this.isAllowed(day));
        },

        isAllowed(day) {
            const date = new Date(this.year, this.month, day);

            return day !== null && date >= min && date <= max;
        },

        isMonthAllowed(month) {
            return new Date(this.year, month + 1, 0) >= min && new Date(this.year, month, 1) <= max;
        },

        isSelected(day) {
            return day !== null && this.value === formatDate(new Date(this.year, this.month, day));
        },

        dayLabel(day) {
            return day === null ? '' : `${day} ${MONTHS[this.month]} ${this.year}`;
        },

        showValue() {
            const date = parseDate(this.value);
            if (date && date >= min && date <= max) {
                this.year = date.getFullYear();
                this.month = date.getMonth();
            }
        },

        keepInRange() {
            if (this.isMonthAllowed(this.month)) {
                return;
            }
            this.month = this.year >= max.getFullYear() ? max.getMonth() : min.getMonth();
        },

        show() {
            if (!this.open) {
                this.showValue();
                this.open = true;
                Alpine.nextTick(() => root.querySelector('[role="dialog"]').scrollIntoView({ block: 'nearest' }));
            }
        },

        hide(returnFocus = false) {
            if (!this.open) {
                return;
            }
            this.open = false;
            if (returnFocus) {
                root.querySelector('input').focus();
            }
        },

        moveMonth(step) {
            const date = new Date(this.year, this.month + step, 1);
            this.month = date.getMonth();
            this.year = date.getFullYear();
        },

        focusDay(day) {
            Alpine.nextTick(() => root.querySelector(`[data-day="${day ?? this.tabDay}"]`)?.focus());
        },

        moveDay(day, step) {
            const date = new Date(this.year, this.month, day + step);
            if (date < min || date > max) {
                return;
            }
            this.month = date.getMonth();
            this.year = date.getFullYear();
            this.focusDay(date.getDate());
        },

        choose(day) {
            this.value = formatDate(new Date(this.year, this.month, day));
            this.hide(true);
        },
    };
}
