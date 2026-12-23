const MONTHS_BN = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
const DIGITS_BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

function digits(value, lang) {
    const text = String(value);
    if (lang !== 'bn') return text;
    return text.replace(/\d/g, (digit) => DIGITS_BN[digit] ?? digit);
}

function asDate(value) {
    if (!value) return null;
    const text = String(value);
    const date = /^\d{4}-\d{2}-\d{2}/.test(text) ? new Date(`${text.slice(0, 10)}T00:00:00`) : new Date(text);
    return Number.isNaN(date.getTime()) ? null : date;
}

export function reportDate(value, lang) {
    const date = asDate(value);
    if (!date) return value ? String(value) : '';
    if (lang === 'bn') {
        return `${digits(date.getDate(), 'bn')} ${MONTHS_BN[date.getMonth()]} ${digits(date.getFullYear(), 'bn')}`;
    }
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

export function reportRange(from, to, lang) {
    const start = reportDate(from, lang);
    if (!to || from === to) return start;
    return `${start} – ${reportDate(to, lang)}`;
}

export function reportDateTime(value, lang) {
    if (!value) return '';
    const [day, time = ''] = String(value).split(' ');
    const date = reportDate(day, lang);
    if (!time) return date;
    return `${date} ${digits(time, lang)}`;
}
