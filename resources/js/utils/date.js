export const dateOnly = (value) => {
    if (typeof value === 'string') return value.slice(0, 10);
    if (value instanceof Date) return value.toISOString().slice(0, 10);
    return '';
};

export const formatDateOnly = (value, locale = 'es-SV', options = { dateStyle: 'medium' }) => {
    const [year, month, day] = dateOnly(value).split('-').map(Number);
    if (!year || !month || !day) return '';
    return new Intl.DateTimeFormat(locale, options).format(new Date(year, month - 1, day));
};
