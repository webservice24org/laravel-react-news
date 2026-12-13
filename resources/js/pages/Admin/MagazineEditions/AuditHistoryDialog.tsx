import { useEffect, useState } from 'react';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { createMagazineApi, MagazineApiError } from './api';
import type { AuditAction, AuditActor, AuditAssignment, AuditEvent, Edition, AuditField, Pagination } from './contracts';

const button = 'rounded-md border px-3 py-2 text-sm font-medium hover:bg-muted focus-visible:outline-2 disabled:opacity-50';
const actionLabels: Record<AuditAction, string> = { create: 'Edition created', update_metadata: 'Metadata updated', assign_articles: 'Manual article assignment', remove_articles: 'Article removal', update_editorial: 'Editorial ordering and roles', assign_automatic_articles: 'Automatic article assignment', publish: 'Edition published', archive: 'Edition archived', restore: 'Edition restored' };
const fields: AuditField[] = ['title', 'slug', 'description', 'cover_image', 'status', 'published_at', 'archived_at'];
const labels: Record<AuditField, string> = { title: 'Title', slug: 'Slug', description: 'Description', cover_image: 'Cover image', status: 'Status', published_at: 'Published at', archived_at: 'Archived at' };
const snapshotFields = ['edition_key', 'edition_type', 'period_start', 'period_end', 'version', ...fields, 'created_at', 'updated_at', 'created_by', 'updated_by', 'id', 'homepage_layout_id', 'year', 'month', 'week'] as const;
function date(value: string | null | undefined, timezone: string, onlyDate = false): string {
    if (!value) return '—';
    if (/^\d{4}-\d{2}-\d{2}$/.test(value)) return value;
    // The accepted application writes raw DB timestamps in Asia/Dhaka. Never parse them in the browser's local zone.
    const normalized = /^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?$/.test(value) ? value.replace(' ', 'T') + '+06:00' : value;
    const instant = new Date(normalized);
    if (Number.isNaN(instant.getTime())) return 'Unavailable';
    return new Intl.DateTimeFormat('en-GB', { timeZone: timezone, dateStyle: 'medium', ...(onlyDate ? {} : { timeStyle: 'short' }) }).format(instant);
}
function actorLabel(actor: AuditActor): string {
    const identity = actor.id === null ? '' : ` (#${actor.id})`;
    if (actor.type === 'administrator') return (actor.name || 'Administrator') + identity;
    if (actor.type === 'deleted') return 'Deleted administrator' + identity;
    if (actor.type === 'system') return 'System';
    return 'Unknown actor';
}
function errorLabel(error: unknown): string {
    if (error instanceof MagazineApiError) {
        if (error.status === 403) return 'You do not have permission to view this history.';
        if (error.status === 401 || error.status === 419) return 'Your session has expired. Reload and sign in.';
        if (error.status === 404) return 'This edition or event is no longer available.';
    }
    return 'Audit history could not be loaded. Please try again.';
}
function Cover({ value }: { value: string }) {
    const [failed, setFailed] = useState(false);
    const safe = /^magazine-covers\/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)$/i.test(value) && value.startsWith('magazine-covers/');
    return <div className="space-y-2"><p className="break-all text-xs">{value}</p>{safe && !failed ? <img src={'/storage/' + value} alt="Historical magazine cover" className="max-h-52 max-w-full rounded border object-contain" loading="lazy" onError={() => setFailed(true)} /> : <p className="text-xs text-muted-foreground">Cover preview unavailable</p>}</div>;
}
function Value({ field, value, timezone }: { field: string; value: string | number | null | undefined; timezone: string }) {
    if (value === undefined) return <span className="text-muted-foreground">Not recorded</span>;
    if (value === null) return <span className="text-muted-foreground">None</span>;
    if (field === 'cover_image' && typeof value === 'string' && value) return <Cover key={value} value={value} />;
    if (typeof value === 'string' && (field.endsWith('_at') || field.startsWith('period_'))) return <>{date(value, timezone, field.startsWith('period_'))}</>;
    return <span className="whitespace-pre-wrap break-words [overflow-wrap:anywhere]">{value === '' ? '(empty)' : String(value)}</span>;
}
function AssignmentValue({ row }: { row: AuditAssignment | null }) {
    return row === null ? <span>Not assigned</span> : <span>Position {row.position} · {row.role}</span>;
}
function AssignmentComparison({ event }: { event: AuditEvent }) {
    if (event.action === 'create' || event.action === 'update_metadata' || event.lifecycle_integrity === false) return null;
    return <section className="min-w-0 space-y-2" aria-label="Editorial assignment comparison">
        <h3 className="font-semibold">Editorial assignment changes</h3>
        {event.assignment_changes === null ? <p className="text-sm">Historical assignment snapshot unavailable or invalid.</p> : event.assignment_changes.length === 0 ? <p className="text-sm">No assignment differences recorded.</p> : event.assignment_changes.map(change => <div key={change.news_post_id} className="rounded border p-3 text-sm"><h4 className="font-medium">Article #{change.news_post_id} · {change.kind}</h4><div className="grid gap-2 sm:grid-cols-2"><div><p className="font-medium">Before</p><AssignmentValue row={change.before} /></div><div><p className="font-medium">After</p><AssignmentValue row={change.after} /></div></div></div>)}
        <details className="rounded border p-3"><summary>Full historical assignment snapshots</summary><div className="grid gap-3 sm:grid-cols-2">{([['Before', event.before_assignments], ['After', event.after_assignments]] as const).map(([label, rows]) => <div key={label}><h4 className="font-medium">{label}</h4>{rows === null ? <p>Unavailable</p> : rows.length === 0 ? <p>No assignments</p> : <ul>{rows.map(row => <li key={row.news_post_id}>Article #{row.news_post_id} · <AssignmentValue row={row} /></li>)}</ul>}</div>)}</div></details>
        <p className="text-xs text-muted-foreground">Historical article IDs are retained even if the original news article is deleted.</p>
    </section>;
}
function Comparison({ event, timezone }: { event: AuditEvent; timezone: string }) {
    const changes = Array.isArray(event.changed_fields) ? {} : event.changed_fields;
    const changed = fields.filter(field => changes[field] !== undefined);
    return <section className="min-w-0 space-y-3" aria-label="Snapshot comparison">
        {event.lifecycle_integrity === false && <p role="alert" className="rounded border border-amber-500 p-3 text-sm">Lifecycle audit snapshot is inconsistent. Recorded values are shown for investigation, not as verified changes.</p>}
        <AssignmentComparison event={event} />
        <h3 className="font-semibold">Changed fields</h3>
        {changed.length === 0 && <p className="text-sm text-muted-foreground">No verified field differences recorded.</p>}
        {changed.map(field => { const diff = changes[field]; if (!diff) return null; return <div key={field} className="space-y-1"><h4 className="text-sm font-medium">{labels[field]}</h4><div className="grid min-w-0 gap-2 sm:grid-cols-2"><div className="min-w-0 rounded border border-red-500/40 p-3 text-sm"><p className="mb-2 font-medium">Before</p><Value field={field} value={diff.before} timezone={timezone} /></div><div className="min-w-0 rounded border border-green-500/40 p-3 text-sm"><p className="mb-2 font-medium">After</p><Value field={field} value={diff.after} timezone={timezone} /></div></div></div>; })}
        <details className="rounded border p-3"><summary className="cursor-pointer font-medium">Full before and after snapshots</summary><div className="mt-3 grid min-w-0 gap-3 sm:grid-cols-2">{([['Before', event.before_snapshot], ['After', event.after_snapshot]] as const).map(([label, snapshot]) => <div key={label} className="min-w-0 space-y-2"><h4 className="font-medium">{label}</h4>{snapshot === null ? <p className="text-sm text-muted-foreground">No snapshot</p> : snapshotFields.map(field => <div key={field} className="min-w-0 border-b pb-2 text-sm"><p className="text-xs text-muted-foreground">{field.replaceAll('_', ' ')}</p><Value field={field} value={snapshot[field]} timezone={timezone} /></div>)}</div>)}</div></details>
    </section>;
}
export default function AuditHistoryDialog({ apiBase, edition, timezone }: { apiBase: string; edition: Edition; timezone: string }) {
    const [open, setOpen] = useState(false);
    const [action, setAction] = useState<AuditAction | ''>('');
    const [page, setPage] = useState(1);
    const [perPage, setPerPage] = useState(10);
    const [attempt, setAttempt] = useState(0);
    const [result, setResult] = useState<Pagination<AuditEvent> | null>(null);
    const [error, setError] = useState('');
    const [selected, setSelected] = useState<number | null>(null);
    const [detail, setDetail] = useState<AuditEvent | null>(null);
    const [detailError, setDetailError] = useState('');
    const [detailAttempt, setDetailAttempt] = useState(0);
    function resetDetail() { setSelected(null); setDetail(null); setDetailError(''); }
    function resetList() { setResult(null); setError(''); resetDetail(); }
    function changeOpen(next: boolean) { resetList(); setAction(''); setPage(1); setPerPage(10); setOpen(next); }
    useEffect(() => {
        if (!open) return;
        const controller = new AbortController();
        createMagazineApi(apiBase).history(edition.id, { action: action || undefined, page, per_page: perPage }, controller.signal).then(data => {
            if (!controller.signal.aborted) setResult(data);
        }).catch((err: unknown) => { if (!controller.signal.aborted) setError(errorLabel(err)); });
        return () => controller.abort();
    }, [apiBase, edition.id, open, action, page, perPage, attempt]);
    useEffect(() => {
        if (!open || selected === null) return;
        const controller = new AbortController();
        createMagazineApi(apiBase).event(edition.id, selected, controller.signal).then(response => {
            if (!controller.signal.aborted) setDetail(response.data);
        }).catch((err: unknown) => { if (!controller.signal.aborted) setDetailError(errorLabel(err)); });
        return () => controller.abort();
    }, [apiBase, edition.id, open, selected, detailAttempt]);
    return <Dialog open={open} onOpenChange={changeOpen}>
        <DialogTrigger asChild><button type="button" className={button}>History</button></DialogTrigger>
        <DialogContent className="flex max-h-[90dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-3xl">
            <DialogHeader className="shrink-0 border-b p-5 pr-10"><DialogTitle>Edition Audit History</DialogTitle><DialogDescription className="break-words">{edition.title} · {edition.edition_key} · {timezone} · Read-only</DialogDescription></DialogHeader>
            <div className="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 sm:p-5">
                <div className="grid gap-2 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                    <label className="grid gap-1 text-sm">Action<select className="w-full rounded-md border bg-background p-2" value={action} onChange={e => { resetList(); setAction(e.target.value as AuditAction | ''); setPage(1); }}><option value="">All actions</option>{Object.entries(actionLabels).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select></label>
                    <label className="grid gap-1 text-sm">Events per page<select className="w-full rounded-md border bg-background p-2" value={perPage} onChange={e => { resetList(); setPerPage(Number(e.target.value)); setPage(1); }}>{[1, 10, 20, 50].map(n => <option key={n} value={n}>{n}</option>)}</select></label>
                    <button type="button" className={button} onClick={() => { resetList(); setAttempt(n => n + 1); }}>Refresh</button>
                </div>
                {error ? <div role="alert" className="space-y-2 rounded border p-3 text-sm"><p>{error}</p><button className={button} type="button" onClick={() => { resetList(); setAttempt(n => n + 1); }}>Retry</button></div> : !result ? <p role="status">Loading audit history…</p> : <>
                    <p role="status" className="text-sm text-muted-foreground">{result.total} events · newest version first</p>
                    {result.data.length === 0 && <p className="rounded border p-4 text-sm">No matching audit events.</p>}
                    <ol className="space-y-3 border-l pl-3">{result.data.map(event => <li key={event.id} className="min-w-0 space-y-2 rounded-lg border p-3"><div className="flex flex-wrap items-center justify-between gap-2"><h3 className="font-medium">{actionLabels[event.action]}</h3><span className="rounded border px-2 py-1 text-xs tabular-nums">v{event.previous_version} → v{event.new_version}</span></div><p className="break-words text-sm">{actorLabel(event.actor)} · {date(event.created_at, timezone)}</p><p className="text-xs text-muted-foreground">{event.lifecycle_integrity === false ? 'Lifecycle snapshot inconsistent · ' : ''}{event.assignment_changes !== null ? `${event.assignment_changes.length} article changes · ` : ''}{Array.isArray(event.changed_fields) ? 'No field differences' : Object.keys(event.changed_fields).filter((f): f is AuditField => fields.includes(f as AuditField)).map(f => labels[f]).join(', ') || 'No field differences'}</p><button type="button" className={button} aria-expanded={selected === event.id} onClick={() => { if (selected === event.id) resetDetail(); else { setDetail(null); setDetailError(''); setSelected(event.id); } }}>{selected === event.id ? 'Hide comparison' : 'View snapshot comparison'}</button>{selected === event.id && <div className="border-t pt-3">{detailError ? <div role="alert"><p>{detailError}</p><button type="button" className={button} onClick={() => { setDetailError(''); setDetailAttempt(n => n + 1); }}>Retry detail</button></div> : detail ? <Comparison event={detail} timezone={timezone} /> : <p role="status">Loading comparison…</p>}</div>}</li>)}</ol>
                    <div className="flex flex-wrap items-center justify-between gap-2"><button type="button" className={button} disabled={page <= 1} onClick={() => { resetList(); setPage(p => p - 1); }}>Previous</button><p className="text-sm">Page {result.current_page} of {result.last_page}</p><button type="button" className={button} disabled={page >= result.last_page} onClick={() => { resetList(); setPage(p => p + 1); }}>Next</button></div>
                </>}
            </div>
            <DialogFooter className="shrink-0 border-t p-4"><button type="button" className={button} onClick={() => changeOpen(false)}>Close</button></DialogFooter>
        </DialogContent>
    </Dialog>;
}
