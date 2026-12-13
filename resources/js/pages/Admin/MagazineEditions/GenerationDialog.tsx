import { periodDate } from './presentation';
import { useEffect, useRef, useState } from 'react';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { createMagazineApi, MagazineApiError } from './api';
import type { GenerationCandidate } from './contracts';

const button = 'rounded-md border px-3 py-2 text-sm font-medium disabled:opacity-50 focus-visible:outline-2';
export default function GenerationDialog({ apiBase, onSuccess }: { apiBase: string; onSuccess: (message: string) => void }) {
    const [open, setOpen] = useState(false);
    const [rows, setRows] = useState<GenerationCandidate[]>([]);
    const [loading, setLoading] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [attempt, setAttempt] = useState(0);
    const submitting = useRef(false);
    useEffect(() => {
        if (!open) return;
        const controller = new AbortController();
        setLoading(true);
        setRows([]);
        setError('');
        void createMagazineApi(apiBase).preview(controller.signal).then(result => {
            if (!controller.signal.aborted) setRows(result.data);
        }).catch(() => {
            if (!controller.signal.aborted) setError('Could not load generation preview. Refresh preview or sign in again.');
        }).finally(() => {
            if (!controller.signal.aborted) setLoading(false);
        });
        return () => controller.abort();
    }, [open, apiBase, attempt]);
    function changeOpen(next: boolean) {
        if (submitting.current) return;
        setRows([]);
        setError('');
        setOpen(next);
    }
    function reload() {
        setRows([]);
        setError('');
        setAttempt(value => value + 1);
    }
    async function confirm() {
        if (loading || submitting.current || rows.length !== 2 || rows.every(row => row.exists)) return;
        submitting.current = true;
        setBusy(true);
        setError('');
        try {
            const result = await createMagazineApi(apiBase).generate({ expected_weekly_key: rows[0].key, expected_monthly_key: rows[1].key });
            setOpen(false);
            onSuccess(result.created ? 'Current period drafts generated. Existing editions and filters retained.' : 'Both current editions already exist. No changes made.');
        } catch (e) {
            setRows([]);
            setError(e instanceof MagazineApiError && e.code === 'generation_preview_stale' ? 'The current period changed. Refresh preview and confirm again.' : e instanceof MagazineApiError && (e.status === 401 || e.status === 419) ? 'Session expired. Reload and sign in again.' : e instanceof MagazineApiError && e.status === 403 ? 'You do not have permission to generate editions.' : 'Generation could not be confirmed. Refresh preview before retrying; existing editions are preserved.');
        } finally {
            submitting.current = false;
            setBusy(false);
        }
    }
    return <Dialog open={open} onOpenChange={changeOpen}>
        <DialogTrigger asChild><button type="button" className={button}>Generate Current Drafts</button></DialogTrigger>
        <DialogContent className="max-h-[85dvh] overflow-y-auto" showCloseButton={!busy} onEscapeKeyDown={e => { if (submitting.current) e.preventDefault(); }} onInteractOutside={e => { if (submitting.current) e.preventDefault(); }}>
            <DialogHeader><DialogTitle>Generate Current Drafts</DialogTitle><DialogDescription>Preview the current ISO week and calendar month in Asia/Dhaka. Only missing drafts will be created. No publication, homepage activation or scheduler changes.</DialogDescription></DialogHeader>
            <div className="grid min-w-0 gap-3" aria-busy={loading || busy} aria-live="polite">
                {loading && <p>Loading preview…</p>}
                {rows.map(row => <div key={row.key} className="min-w-0 rounded-md border p-3 text-sm"><p className="break-all font-medium">{row.key}</p><p>{periodDate(row.start)} – {periodDate(row.end)}</p><p className="text-muted-foreground">{row.exists ? 'Already exists — preserved' : 'Missing — draft will be created'}</p></div>)}
                {rows.length === 2 && rows.every(row => row.exists) && <p>Both editions already exist. Nothing needs to be generated.</p>}
            </div>
            {error && <p role="alert" className="break-words text-sm text-destructive">{error}</p>}
            <button type="button" className={button} onClick={reload} disabled={loading || busy}>Refresh preview</button>
            <DialogFooter><button type="button" className={button} disabled={busy} onClick={() => changeOpen(false)}>Cancel</button><button type="button" className={button + ' bg-primary text-primary-foreground'} disabled={loading || busy || rows.length !== 2 || rows.every(row => row.exists)} onClick={() => void confirm()}>{busy ? 'Generating…' : 'Confirm generation'}</button></DialogFooter>
        </DialogContent>
    </Dialog>;
}
