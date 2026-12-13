import type { DraftInput, EditionType } from './contracts';

const day = 86400000;
const monday = (year: number) => {
    const jan4 = new Date(Date.UTC(year, 0, 4));
    return jan4.getTime() - ((jan4.getUTCDay() + 6) % 7) * day;
};
const date = (time: number) => new Date(time).toISOString().slice(0, 10);
const pad = (n: number) => String(n).padStart(2, '0');
export const validYear = (year: string) => /^\d{4}$/.test(year) && Number(year) >= 1900 && Number(year) <= 9998;
export const weeksInYear = (year: number) => Math.round((monday(year + 1) - monday(year)) / (7 * day));

export function draftPeriod(type: EditionType, yearText: string, unitText: string): { input: DraftInput; key: string; start: string; end: string } | null {
    if (!validYear(yearText) || !/^\d{1,2}$/.test(unitText)) return null;
    const year = Number(yearText);
    const unit = Number(unitText);
    if (unit < 1 || unit > (type === 'weekly' ? weeksInYear(year) : 12)) return null;
    if (type === 'weekly') {
        const start = monday(year) + (unit - 1) * 7 * day;
        return { input: { type, year, week: unit }, key: `weekly-${year}-w${pad(unit)}`, start: date(start), end: date(start + 6 * day) };
    }
    return { input: { type, year, month: unit }, key: `monthly-${year}-${pad(unit)}`, start: date(Date.UTC(year, unit - 1, 1)), end: date(Date.UTC(year, unit, 0)) };
}

export function currentDhakaPeriod(now = new Date()) {
    const parts = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dhaka', year: 'numeric', month: 'numeric', day: 'numeric' }).formatToParts(now);
    const get = (key: string) => Number(parts.find(p => p.type === key)?.value);
    const year = get('year');
    const month = get('month');
    const today = Date.UTC(year, month - 1, get('day'));
    const isoYear = today < monday(year) ? year - 1 : today >= monday(year + 1) ? year + 1 : year;
    return { year: String(year), month: String(month), isoYear: String(isoYear), week: String(Math.floor((today - monday(isoYear)) / (7 * day)) + 1) };
}
