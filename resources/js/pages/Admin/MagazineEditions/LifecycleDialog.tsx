import { useEffect, useRef, useState } from 'react';
import toast from 'react-hot-toast';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { createMagazineApi, lifecycleActionFor, lifecycleCanConfirm, lifecycleDisplayTime, MagazineApiError } from './api';
import type { LifecycleAction, LifecycleReadiness, LifecycleIssue } from './api';
import type { Edition } from './contracts';
import { useMagazineConfirmation } from './useMagazineConfirmation';

const button = 'min-h-11 min-w-0 rounded-md border px-3 py-2 text-sm font-medium whitespace-normal break-words hover:bg-muted focus-visible:outline-2 disabled:pointer-events-none disabled:opacity-50';
const labels: Record<string, string> = { no_articles: 'Assign at least one eligible article.', article_ineligible: 'Article is not currently eligible.', article_missing: 'Assigned article is missing.', cover_missing: 'No cover selected (optional).', description_missing: 'No description (optional).', outside_period: 'Article is outside this edition period.', cover_unavailable: 'Referenced cover is unavailable.', invalid_cover_reference: 'Invalid cover reference.', stale_version: 'Edition version changed.', not_draft: 'Edition is no longer a draft.', invalid_period: 'Invalid edition period.', invalid_title: 'Invalid edition title.', invalid_slug: 'Invalid edition slug.', invalid_description: 'Invalid description.', invalid_assignment: 'Invalid editorial assignment.', duplicate_article_or_position: 'Duplicate article or position.', invalid_lifecycle_state: 'Invalid lifecycle state.', version_limit: 'Edition version limit reached.' };
function IssueList({ issues }: { issues: LifecycleIssue[] }) {
    return <ul className="list-disc space-y-1 pl-5 text-sm">{issues.map((issue, i) => <li key={i}>{Object.prototype.hasOwnProperty.call(labels, issue.code) ? labels[issue.code] : 'Unrecognized readiness issue.'}{issue.newsPostId !== null ? ` (News #${issue.newsPostId})` : ''}</li>)}</ul>;
}
const titles = { publish: 'Publish edition', archive: 'Archive edition', restore: 'Restore edition' };
function safeError(error: unknown): string {
    if (error instanceof MagazineApiError) {
        if (error.status === 401 || error.status === 419) return 'Session expired. Reload and sign in again.';
        if (error.status === 403) return 'You do not have permission for this operation.';
        if (error.code === 'readiness_failed') return 'Current publication requirements are not satisfied. Refresh before trying again.';
        if (error.code === 'version_limit') return 'Edition version limit reached. Contact an administrator.';
        if (error.status === 409 || error.status === 422) return 'Edition state or version changed. Refresh before trying again.';
        if (error.status === 404) return 'Edition is no longer available.';
    }
    return 'The result could not be confirmed. Refresh the edition before taking another action.';
}
export default function LifecycleDialog({ apiBase, edition, onSuccess, onRefresh }: { apiBase: string; edition: Edition; onSuccess: (message: string) => void; onRefresh: () => void }) {
    const [open, setOpen] = useState(false);
    const [row, setRow] = useState<Edition | null>(null);
    const [readiness, setReadiness] = useState<LifecycleReadiness | null>(null);
    const [loading, setLoading] = useState(true);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [attempt, setAttempt] = useState(0);
    const submitting = useRef(false);
    const needsListingRefresh = useRef(false);
    const intent = useRef<LifecycleAction>(lifecycleActionFor(edition.status));
    const confirmation = useMagazineConfirmation();
    useEffect(() => {
        if (!open) return;
        const controller = new AbortController();
        setLoading(true); setRow(null); setReadiness(null); setError('');
        const api = createMagazineApi(apiBase);
        void (async () => {
            try {
                const { data } = await api.show(edition.id, controller.signal);
                const check = data.status === 'draft' && intent.current === 'publish' ? await api.lifecycleReadiness(data.id, data.version, controller.signal) : null;
                if (!controller.signal.aborted) {
                    setRow(data); setReadiness(check);
                    if (lifecycleActionFor(data.status) !== intent.current || data.version !== edition.version) needsListingRefresh.current = true;
                }
            } catch (e) { if (!controller.signal.aborted) { setError(safeError(e)); needsListingRefresh.current = true; } }
            finally { if (!controller.signal.aborted) setLoading(false); }
        })();
        return () => controller.abort();
    }, [open, apiBase, edition.id, edition.version, attempt]);
    function changeOpen(next: boolean) {
        if (submitting.current || confirmation.isPending()) return;
        if (next) { intent.current = lifecycleActionFor(edition.status); needsListingRefresh.current = false; }
        setRow(null); setReadiness(null); setError(''); setLoading(true); setOpen(next);
        if (!next && needsListingRefresh.current) { needsListingRefresh.current = false; onRefresh(); }
    }
    async function mutate(snapshot: Edition, action: LifecycleAction) {
        if (submitting.current || action !== intent.current || !lifecycleCanConfirm(action, snapshot, readiness)) return;
        submitting.current = true; setBusy(true); setError('');
        try {
            const result = await createMagazineApi(apiBase).lifecycleMutate(snapshot.id, snapshot.version, action);
            setOpen(false);
            needsListingRefresh.current = false;
            onSuccess(`Edition ${result.status === 'archived' ? 'archived' : action === 'restore' ? 'restored' : 'published'} (version ${result.version}).`);
        } catch (e) {
            needsListingRefresh.current = true;
            const message = safeError(e); setError(message); setRow(null); setReadiness(null); toast.error(message);
        } finally { submitting.current = false; setBusy(false); }
    }
    const action = open ? intent.current : lifecycleActionFor(edition.status);
    const changedAction = row !== null && lifecycleActionFor(row.status) !== action;
    const allowed = !loading && !busy && !error && lifecycleCanConfirm(action, row, readiness);
    const locked = busy || confirmation.pending;
    return <Dialog open={open} onOpenChange={changeOpen}>
        <DialogTrigger asChild><button type="button" className={button}>{titles[lifecycleActionFor(edition.status)]}</button></DialogTrigger>
        <DialogContent className="flex max-h-[calc(100dvh-1rem)] w-[calc(100%-1rem)] max-w-[calc(100%-1rem)] flex-col gap-0 overflow-hidden p-0 sm:max-h-[90dvh] sm:max-w-xl" showCloseButton={!locked} onEscapeKeyDown={e => { if (submitting.current || confirmation.isPending()) e.preventDefault(); }} onInteractOutside={e => { if (submitting.current || confirmation.isPending()) e.preventDefault(); }}>
            <DialogHeader className="shrink-0 border-b p-3 pr-10 sm:p-5 sm:pr-10"><DialogTitle>{titles[action]}</DialogTitle><DialogDescription>Review current edition state before confirming. Public homepage activation is separate.</DialogDescription></DialogHeader>
            <div aria-busy={loading || busy} className="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain p-3 sm:p-5 [overflow-wrap:anywhere]">
                {loading && <p role="status">Loading current edition…</p>}
                {error && <div role="alert" className="space-y-1 rounded-md border border-destructive/30 p-3 text-sm"><p className="text-destructive">{error}</p><p className="text-muted-foreground">Refresh to review current server state. No operation is automatically retried. Check audit history if the outcome was uncertain.</p></div>}
                {changedAction && <div role="alert" className="rounded-md border p-3 text-sm">Edition status changed since the listing was loaded. Close and refresh the listing before choosing a different action.</div>}
                {row && !changedAction && row.version !== edition.version && <p role="status" className="text-sm text-muted-foreground">Version changed since listing: review the current version below before confirming.</p>}
                {row && row.version >= 4294967295 && <p role="alert" className="text-sm text-destructive">Edition version limit reached.</p>}
                {row && <><p className="font-medium">{row.title}</p><p className="text-sm capitalize">{row.status} · Version {row.version}</p>{row.published_at && <p className="text-sm">Original publication: {lifecycleDisplayTime(row.published_at)} (Asia/Dhaka)</p>}{row.archived_at && <p className="text-sm">Archived: {lifecycleDisplayTime(row.archived_at)} (Asia/Dhaka)</p>}</>}
                {readiness && <><p role="status" className="break-words font-medium">{readiness.ready ? 'Ready for publication' : 'Publication blocked'} · {readiness.eligibleCount}/{readiness.articleCount} eligible</p><p className="text-xs text-muted-foreground">Checked: {readiness.asOf}</p>{readiness.blockers.length > 0 && <section><h3 className="font-medium">Blocking issues</h3><IssueList issues={readiness.blockers} /></section>}{readiness.warnings.length > 0 && <section><h3 className="font-medium">Warnings</h3><IssueList issues={readiness.warnings} /></section>}</>}
                {row && !changedAction && action === 'archive' && <p className="text-sm">Archive this edition without deleting its editorial content or original publication timestamp.</p>}
                {row && !changedAction && action === 'restore' && <p className="text-sm">Restoration preserves the original publication timestamp. Current readiness is validated by the server before restoration.</p>}
            </div>
            <DialogFooter className="grid shrink-0 grid-cols-2 gap-2 border-t bg-background p-3 sm:flex sm:flex-wrap sm:p-5"><button type="button" className={button} disabled={locked || loading || changedAction} onClick={() => { if (submitting.current || confirmation.isPending()) return; setError(''); setLoading(true); setRow(null); setReadiness(null); setAttempt(v => v + 1); }}>Refresh</button><button type="button" className={button} disabled={locked} onClick={() => changeOpen(false)}>{changedAction ? 'Close and refresh listing' : 'Cancel'}</button><button type="button" className={button + ' col-span-2 bg-primary text-primary-foreground hover:bg-primary/90'} disabled={!allowed || confirmation.pending} onClick={() => { if (!row || !allowed || submitting.current || confirmation.isPending()) return; confirmation.request({ title: titles[action], description: `Confirm ${action} for ${row.title} at version ${row.version}. The server checks current state before committing.`, confirmLabel: titles[action], destructive: action === 'archive', action: () => void mutate(row, action) }); }}>{busy ? 'Working…' : titles[action]}</button></DialogFooter>
            {confirmation.dialog}
        </DialogContent>
    </Dialog>;
}
