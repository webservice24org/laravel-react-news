// Only local, approved cover paths may be rendered.
export function coverUrl(value: unknown): string | undefined {
    return typeof value === 'string' && /^magazine-covers\/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)$/i.test(value) ? '/storage/' + value : undefined;
}

export function periodDate(value: string): string {
    const date = new Date(/^\d{4}-\d{2}-\d{2}$/.test(value) ? value + 'T00:00:00+06:00' : value);
    return Number.isNaN(date.getTime()) ? 'Unavailable' : new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Dhaka', day: 'numeric', month: 'short', year: 'numeric' }).format(date);
}
