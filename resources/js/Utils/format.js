import { reactive } from 'vue';

// Currency comes from General Settings (shared Inertia prop site.currency).
// It is reactive, so every formatted amount re-renders when the setting changes.
export const currencyState = reactive({ code: 'USD', symbol: '$', decimals: 2 });

export function setCurrency(currency) {
    if (!currency) return;
    currencyState.code = currency.code;
    currencyState.symbol = currency.symbol;
    currencyState.decimals = currency.decimals ?? 2;
}

const compact = new Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 1 });
const number = new Intl.NumberFormat('en-US');

export function formatMoney(value, precise = false) {
    const amount = Number(value) || 0;
    const digits = precise ? currencyState.decimals : 0;
    const formatted = new Intl.NumberFormat('en-US', { minimumFractionDigits: digits, maximumFractionDigits: digits }).format(Math.abs(amount));

    // Letter-only symbols get a space ("RM 1,200"); glyphs stay attached ("$1,200").
    const symbol = /^[A-Za-z]+$/.test(currencyState.symbol) ? `${currencyState.symbol} ` : currencyState.symbol;
    const negative = amount < 0 && /[1-9]/.test(formatted);

    return `${negative ? '-' : ''}${symbol}${formatted}`;
}

export function formatCompact(value) {
    return compact.format(Number(value) || 0);
}

export function formatValue(value, format) {
    switch (format) {
        case 'currency':
            return formatMoney(value);
        case 'percent':
            return `${Number(value).toFixed(1)}%`;
        default:
            return number.format(Number(value) || 0);
    }
}

export function formatDate(value) {
    if (!value) return '';
    // `YYYY-MM-DD` must be parsed as a local date, otherwise timezones shift it by a day.
    const date = /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(`${value}T00:00:00`) : new Date(value);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

const units = [
    ['year', 31536000],
    ['month', 2592000],
    ['day', 86400],
    ['hour', 3600],
    ['minute', 60],
];
const rtf = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });

export function timeAgo(value) {
    const seconds = Math.round((new Date(value).getTime() - Date.now()) / 1000);
    const abs = Math.abs(seconds);
    if (abs < 45) return 'just now';
    for (const [unit, size] of units) {
        if (abs >= size) return rtf.format(Math.round(seconds / size), unit);
    }
    return rtf.format(Math.round(seconds / 60), 'minute');
}

export function today() {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

export function titleCase(value) {
    return String(value ?? '').replace(/(^|[\s_-])(\w)/g, (_, sep, ch) => (sep === '-' || sep === '_' ? ' ' : sep) + ch.toUpperCase());
}
