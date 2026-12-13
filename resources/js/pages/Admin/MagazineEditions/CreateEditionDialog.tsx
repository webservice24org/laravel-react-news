import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { createMagazineApi, MagazineApiError } from './api';
import { currentDhakaPeriod, draftPeriod, validYear, weeksInYear } from './calendar';
import type { EditionType } from './contracts';

const field = 'w-full min-w-0 rounded-md border bg-background px-3 py-2 text-sm focus-visible:outline-2';
const button = 'rounded-md border px-3 py-2 text-sm font-medium disabled:opacity-50 focus-visible:outline-2';

export default function CreateEditionDialog({ apiBase, onSuccess }: { apiBase: string; onSuccess: (message: string) => void }) {
    const [open, setOpen] = useState(false);
    const [type, setType] = useState<EditionType>('weekly');
    const [year, setYear] = useState('');
    const [unit, setUnit] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const submitting = useRef(false);
    const period = draftPeriod(type, year, unit);
    const maximum = type === 'monthly' ? 12 : validYear(year) ? weeksInYear(Number(year)) : 0;
    function choose(next: EditionType) {
        const current = currentDhakaPeriod();
        setType(next);
        setYear(next === 'weekly' ? current.isoYear : current.year);
        setUnit(next === 'weekly' ? current.week : current.month);
        setError('');
    }
    function changeOpen(next: boolean) {
        if (submitting.current) return;
        if (next) choose('weekly');
        setOpen(next);
    }
    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!period || submitting.current) return;
        submitting.current = true;
        setBusy(true);
        setError('');
        try {
            const result = await createMagazineApi(apiBase).create(period.input);
            setOpen(false);
            onSuccess(result.created ? `Draft ${result.data.edition_key} created. Current filters are retained.` : `Edition ${result.data.edition_key} already exists (${result.data.status}). No changes made. Current filters are retained.`);
        } catch (e) {
            if (e instanceof MagazineApiError && (e.status === 401 || e.status === 419)) setError('Session expired. Reload and sign in before retrying.');
            else if (e instanceof MagazineApiError && e.status === 403) setError('You do not have permission to create editions.');
            else if (e instanceof MagazineApiError && e.status === 422) setError('The server rejected this period. Check the year and week or month.');
            else if (e instanceof MagazineApiError && e.status === 409) setError('The edition conflicts with an existing record. Refresh the list before retrying.');
            else setError('Could not confirm creation. Retrying the same period is safe; the server prevents duplicate editions.');
        } finally {
            submitting.current = false;
            setBusy(false);
        }
    }
    return <Dialog open={open} onOpenChange={changeOpen}>
        <DialogTrigger asChild><button type="button" className={button + ' bg-primary text-primary-foreground'}>+ New Edition</button></DialogTrigger>
        <DialogContent className="max-h-[85dvh] overflow-y-auto" showCloseButton={!busy} onEscapeKeyDown={e => { if (submitting.current) e.preventDefault(); }} onInteractOutside={e => { if (submitting.current) e.preventDefault(); }}>
            <DialogHeader><DialogTitle>Create Magazine Edition</DialogTitle><DialogDescription>Create a weekly or monthly draft. This will not publish an edition or activate a homepage.</DialogDescription></DialogHeader>
            <form onSubmit={submit} className="grid min-w-0 gap-4" aria-busy={busy}>
                <fieldset disabled={busy} className="grid min-w-0 gap-3">
                    <legend className="mb-2 text-sm font-medium">Edition period</legend>
                    <label className="text-sm">Edition type<select className={field} value={type} onChange={e => choose(e.target.value === 'monthly' ? 'monthly' : 'weekly')}><option value="weekly">Weekly</option><option value="monthly">Monthly</option></select></label>
                    <label className="text-sm">{type === 'weekly' ? 'ISO year' : 'Calendar year'}<input className={field} inputMode="numeric" maxLength={4} value={year} onChange={e => { setYear(e.target.value); setUnit(''); setError(''); }} /></label>
                    <label className="text-sm">{type === 'weekly' ? 'ISO week' : 'Month'}<select className={field} value={unit} disabled={!validYear(year)} onChange={e => { setUnit(e.target.value); setError(''); }}><option value="">Select period</option>{Array.from({ length: maximum }, (_, i) => <option key={i + 1} value={i + 1}>{type === 'weekly' ? `Week ${i + 1}` : new Intl.DateTimeFormat('en', { month: 'long', timeZone: 'UTC' }).format(new Date(Date.UTC(2024, i, 1)))}</option>)}</select></label>
                </fieldset>
                <div className="min-w-0 rounded-md border bg-muted/30 p-3 text-sm" aria-live="polite"><p className="font-medium">Edition preview</p>{period ? <><p className="break-all">{period.key}</p><p>{period.start} – {period.end}</p><p className="text-muted-foreground">Asia/Dhaka · New drafts start at version 1</p></> : <p>Enter a valid year (1900–9998) and select a period.</p>}</div>
                {error && <p role="alert" className="break-words text-sm text-destructive">{error}</p>}
                <DialogFooter><button type="button" className={button} disabled={busy} onClick={() => changeOpen(false)}>Cancel</button><button type="submit" className={button + ' bg-primary text-primary-foreground'} disabled={!period || busy}>{busy ? 'Creating…' : 'Create Draft'}</button></DialogFooter>
            </form>
        </DialogContent>
    </Dialog>;
}
