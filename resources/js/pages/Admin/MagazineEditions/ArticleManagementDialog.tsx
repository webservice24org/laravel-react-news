import { ArrowDown, ArrowUp, Newspaper, RefreshCw } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import toast from 'react-hot-toast';
import { useMagazineConfirmation } from './useMagazineConfirmation';
import type { Confirmation } from './useMagazineConfirmation';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { MagazineApiError } from './api';
import { articleRoles, createArticleApi } from './articleApi';
import type { ArticleRole, AssignedArticle, CandidateArticle, CandidateFilters, EditorialSnapshot } from './articleApi';
import type { Edition, Pagination } from './contracts';
import { periodDate } from './presentation';

const button = 'min-h-10 max-w-full whitespace-normal [overflow-wrap:anywhere] rounded-md border px-3 py-2 text-sm font-medium hover:bg-muted focus-visible:outline-2 disabled:cursor-not-allowed disabled:opacity-50';
const primary = 'min-h-10 max-w-full whitespace-normal [overflow-wrap:anywhere] rounded-md bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 focus-visible:outline-2 disabled:cursor-not-allowed disabled:opacity-50';
const field = 'min-h-10 w-full min-w-0 rounded-md border bg-background px-3 py-2 text-sm focus-visible:outline-2 disabled:opacity-50';
const pageSize = 20;
type ArticleApi = ReturnType<typeof createArticleApi>;
type Mutation = () => Promise<number>;
type Ask = (confirmation: Confirmation) => void;
function message(error: unknown): string {
    if (error instanceof MagazineApiError) {
        if (error.status === 401 || error.status === 419) return 'Session expired. Reload the page and sign in again.';
        if (error.status === 403) return 'You do not have permission to manage these articles.';
        if (error.status === 404) return 'The edition no longer exists.';
        if (error.status === 409) return 'The edition or eligible articles changed. Refresh and review the latest data before trying again.';
        if (error.status === 422) return 'The server rejected the article request. Review eligibility, filters and selected articles.';
        if (error.code === 'editorial_limit') return 'This edition exceeds the supported 10,000-article workspace limit.';
        if (error.code === 'invalid_article_response' || error.code === 'invalid_response') return 'Unexpected server response. Refresh before continuing.';
    }
    return 'The request could not be completed. Refresh to check the current edition before retrying.';
}
function dateText(value: string | null): string {
    if (!value) return 'Not published';
    const normalized = /^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?$/.test(value) ? value.replace(' ', 'T') + '+06:00' : value;
    const date = new Date(normalized);
    return Number.isNaN(date.getTime()) ? 'Date unavailable' : new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Dhaka', dateStyle: 'medium', timeStyle: 'short' }).format(date);
}
function category(value: string): number | undefined {
    if (!value.trim()) return undefined;
    const n = Number(value);
    if (!/^\d+$/.test(value) || !Number.isSafeInteger(n) || n < 1) throw new Error('Enter a positive category ID, or leave it blank.');
    return n;
}
function Paging({ page, last, onPage, disabled }: { page: number; last: number; onPage: (page: number) => void; disabled: boolean }) {
    return <div className="flex flex-wrap items-center justify-between gap-2 border-t pt-3 text-sm"><span>Page {page} of {last}</span><div className="flex gap-2"><button type="button" className={button} disabled={disabled || page <= 1} onClick={() => onPage(page - 1)}>Previous</button><button type="button" className={button} disabled={disabled || page >= last} onClick={() => onPage(page + 1)}>Next</button></div></div>;
}
function RoleField({ value, onChange, disabled, label }: { value: ArticleRole; onChange: (value: ArticleRole) => void; disabled: boolean; label: string }) {
    return <select aria-label={label} value={value} disabled={disabled} className={field + ' capitalize'} onChange={e => onChange(e.target.value as ArticleRole)}>{articleRoles.map(role => <option key={role} value={role}>{role}</option>)}</select>;
}

function Candidates({ apiBase, snapshot, busy, perform, ask }: { apiBase: string; snapshot: EditorialSnapshot; busy: boolean; ask: Ask; perform: (operation: Mutation, success: string) => void }) {
    const [search, setSearch] = useState('');
    const [categoryId, setCategoryId] = useState('');
    const [outside, setOutside] = useState(false);
    const [role, setRole] = useState<ArticleRole>('standard');
    const [filters, setFilters] = useState<CandidateFilters>({ mode: 'manual', allow_outside_period: false, page: 1, per_page: pageSize });
    const [result, setResult] = useState<Pagination<CandidateArticle> | null>(null);
    const [error, setError] = useState('');
    const [inputError, setInputError] = useState('');
    const [selected, setSelected] = useState<number[]>([]);
    const editionId = snapshot.edition.id;
    useEffect(() => {
        const controller = new AbortController();
        createArticleApi(apiBase, editionId).candidates(filters, controller.signal).then(page => {
            if (controller.signal.aborted) return;
            if (page.current_page > page.last_page) { setFilters(old => ({ ...old, page: page.last_page })); return; }
            setResult(page);
        }).catch(e => { if (!controller.signal.aborted) setError(message(e)); });
        return () => controller.abort();
    }, [apiBase, editionId, filters]);
    function load(next: CandidateFilters) { setSelected([]); setResult(null); setError(''); setFilters(next); }
    function applyFilters() {
        try { const id = category(categoryId); setCategoryId(id === undefined ? '' : String(id)); setInputError(''); load({ mode: 'manual', allow_outside_period: outside, search: search.trim() || undefined, category_id: id, page: 1, per_page: pageSize }); }
        catch (e) { setInputError(e instanceof Error ? e.message : 'Invalid filters.'); }
    }
    const filtersChanged = search.trim() !== (filters.search ?? '') || categoryId.trim() !== (filters.category_id === undefined ? '' : String(filters.category_id)) || outside !== filters.allow_outside_period;
    function assign() {
        if (busy || filtersChanged || !result || !selected.length) return;
        const confirm = filters.allow_outside_period ? `Assign ${selected.length} article(s), explicitly allowing publication outside this edition’s period?` : `Assign ${selected.length} selected article(s) as ${role}?`;
        const api = createArticleApi(apiBase, editionId);
        const input = { version: snapshot.edition.version, article_ids: [...selected], role, allow_outside_period: filters.allow_outside_period };
        ask({ title: filters.allow_outside_period ? 'Confirm outside-period assignment' : 'Assign selected articles', description: confirm, confirmLabel: 'Assign articles', action: () => perform(() => api.assign(input), 'Selected articles assigned.') });
    }
    return <section className="min-w-0 space-y-4 rounded-lg border p-3 sm:p-4" aria-label="Manual article assignment">
        <div><h3 className="font-semibold">Find eligible articles</h3><p className="text-sm text-muted-foreground">Only published, active, eligible and unassigned news is returned by the server.</p></div>
        <form className="grid gap-3 sm:grid-cols-2" onSubmit={e => { e.preventDefault(); applyFilters(); }}>
            <label className="text-sm">Search title or slug<input className={field} value={search} maxLength={200} disabled={busy} onChange={e => setSearch(e.target.value)} /></label>
            <label className="text-sm">Category ID (optional)<input className={field} inputMode="numeric" value={categoryId} disabled={busy} onChange={e => setCategoryId(e.target.value)} /></label>
            <label className="flex items-start gap-2 text-sm sm:col-span-2"><input type="checkbox" className="mt-1 size-4 shrink-0 accent-blue-600" checked={outside} disabled={busy} onChange={e => setOutside(e.target.checked)} />Allow articles published outside the edition period (manual assignment only)</label>
            <div className="flex flex-wrap gap-2 sm:col-span-2"><button className={button} disabled={busy} type="submit">Search / apply filters</button><button className={button} type="button" disabled={busy} onClick={() => { setSearch(''); setCategoryId(''); setOutside(false); setInputError(''); load({ mode: 'manual', allow_outside_period: false, page: 1, per_page: pageSize }); }}>Reset filters</button></div>
        </form>
        {inputError && <p role="alert" className="text-sm text-red-600 dark:text-red-400">{inputError}</p>}
        {filtersChanged && <p role="status" className="text-sm text-muted-foreground">Apply the changed filters before selecting articles.</p>}
        {filters.allow_outside_period && <p className="rounded-md border border-amber-500/60 p-2 text-sm">Outside-period candidates are enabled. Assignment requires explicit confirmation.</p>}
        {error ? <div role="alert" className="space-y-2 text-sm"><p>{error}</p><button className={button} type="button" onClick={() => load({ ...filters })} disabled={busy}>Retry candidates</button></div> : !result ? <p role="status" className="text-sm text-muted-foreground">Loading candidates…</p> : <>
            <div className="grid min-w-0 gap-3 sm:flex sm:flex-wrap sm:items-end"><div className="mr-auto text-sm"><strong>{result.total}</strong> eligible · {selected.length} selected on this page</div><label className="text-sm">Assignment role<RoleField value={role} onChange={setRole} disabled={busy} label="Assignment role" /></label><button type="button" className={primary} disabled={busy || filtersChanged || !selected.length} onClick={assign}>Assign selected</button></div>
            {result.data.length === 0 ? <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">No eligible articles match these filters.</p> : <div className="divide-y rounded-md border">
                <label className="flex items-center gap-2 p-3 text-sm"><input type="checkbox" checked={selected.length === result.data.length} disabled={busy || filtersChanged} onChange={e => setSelected(e.target.checked ? result.data.map(row => row.id) : [])} />Select all on this page</label>
                {result.data.map(row => <label key={row.id} className="flex min-w-0 cursor-pointer items-start gap-3 p-3 hover:bg-muted/40"><input type="checkbox" className="mt-1 size-4 shrink-0 accent-blue-600" checked={selected.includes(row.id)} disabled={busy || filtersChanged} onChange={e => setSelected(old => e.target.checked ? [...old, row.id] : old.filter(id => id !== row.id))} /><span className="min-w-0"><span className="block [overflow-wrap:anywhere] text-sm font-medium">{row.news_title}</span><span className="block [overflow-wrap:anywhere] text-xs text-muted-foreground">#{row.id} · {dateText(row.published_at)}</span></span></label>)}
            </div>}
            <Paging page={result.current_page} last={result.last_page} disabled={busy || filtersChanged} onPage={page => load({ ...filters, page })} />
        </>}
    </section>;
}

function Automatic({ apiBase, snapshot, busy, perform, ask }: { apiBase: string; snapshot: EditorialSnapshot; busy: boolean; ask: Ask; perform: (operation: Mutation, success: string) => void }) {
    const [limit, setLimit] = useState('20');
    const [categoryId, setCategoryId] = useState('');
    const [result, setResult] = useState<Awaited<ReturnType<ArticleApi['preview']>> | null>(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');
    const pending = useRef<AbortController | null>(null);
    useEffect(() => () => pending.current?.abort(), []);
    function clear() { pending.current?.abort(); pending.current = null; setLoading(false); setResult(null); setError(''); }
    async function preview() {
        if (pending.current || busy) return;
        clear();
        let id: number | undefined;
        const count = Number(limit);
        try { id = category(categoryId); if (!/^\d+$/.test(limit) || !Number.isInteger(count) || count < 1 || count > 100) throw new Error('Enter a limit from 1 to 100.'); }
        catch (e) { setError(e instanceof Error ? e.message : 'Invalid preview filters.'); return; }
        const controller = new AbortController(); pending.current = controller; setLoading(true);
        try {
            const next = await createArticleApi(apiBase, snapshot.edition.id).preview(snapshot, count, id, controller.signal);
            if (!controller.signal.aborted) setResult(next);
        } catch (e) { if (!controller.signal.aborted) setError(message(e)); }
        finally { if (pending.current === controller) { pending.current = null; setLoading(false); } }
    }
    return <section className="min-w-0 space-y-4 rounded-lg border p-3 sm:p-4" aria-label="Automatic article selection">
        <div><h3 className="font-semibold">Automatic assignment</h3><p className="text-sm text-muted-foreground">Preview the latest eligible articles within the edition period. Existing assignments, roles and positions will be preserved.</p></div>
        <form className="grid gap-3 sm:grid-cols-2" onSubmit={e => { e.preventDefault(); void preview(); }}><label className="text-sm">Maximum additions (1–100)<input className={field} type="number" min={1} max={100} value={limit} disabled={busy || loading} onChange={e => { clear(); setLimit(e.target.value); }} required /></label><label className="text-sm">Category ID (optional)<input className={field} inputMode="numeric" value={categoryId} disabled={busy || loading} onChange={e => { clear(); setCategoryId(e.target.value); }} /></label><div className="sm:col-span-2"><button type="submit" className={button} disabled={busy || loading}>{loading ? 'Preparing preview…' : 'Preview automatic selection'}</button></div></form>
        {error && <p role="alert" className="text-sm text-red-600 dark:text-red-400">{error}</p>}
        {result && <div className="space-y-3 rounded-md border p-3"><div className="grid gap-2 sm:grid-cols-3 text-sm"><div>Existing: <strong>{result.preview.existing.length}</strong></div><div>Additions: <strong>{result.preview.additions.length}</strong></div><div>Final count: <strong>{result.preview.finalCount}</strong></div></div><p className="text-xs text-muted-foreground">Eligible: {result.preview.eligible} · Preview version {result.preview.version} · {dateText(result.preview.asOf)}</p>
            {result.titles.length ? <ol className="max-h-64 divide-y overflow-y-auto rounded-md border">{result.titles.map((row, i) => <li key={row.id} className="p-2 text-sm [overflow-wrap:anywhere]"><span className="text-muted-foreground">Position {result.preview.additions[i].position} · #{row.id} · </span>{row.news_title} <span className="text-xs text-muted-foreground">(standard)</span></li>)}</ol> : <p className="text-sm text-muted-foreground">No eligible additions. Nothing to commit.</p>}
            <div className="flex flex-wrap gap-2"><button type="button" className={primary} disabled={busy || !result.preview.additions.length} onClick={() => { const api = createArticleApi(apiBase, snapshot.edition.id); const preview = result.preview; ask({ title: 'Confirm automatic assignment', description: `Append ${preview.additions.length} article(s) to this edition? Existing assignments will be preserved.`, confirmLabel: 'Assign articles', action: () => perform(() => api.commit(preview), 'Automatic articles assigned.') }); }}>Confirm automatic assignment</button><button type="button" className={button} disabled={busy} onClick={clear}>Discard preview</button></div></div>}
    </section>;
}

function ReadyWorkspace({ apiBase, snapshot, busy, perform, setDirty, ask }: { apiBase: string; snapshot: EditorialSnapshot; busy: boolean; ask: Ask; perform: (operation: Mutation, success: string) => void; setDirty: (dirty: boolean) => void }) {
    const { edition, articles } = snapshot;
    const [rows, setRows] = useState(articles);
    const [page, setPage] = useState(1);
    const [tab, setTab] = useState<'assigned' | 'manual' | 'automatic'>('assigned');
    const editable = edition.status === 'draft';
    const dirty = rows.some((row, i) => row.news_post_id !== articles[i].news_post_id || row.role !== articles[i].role);
    const last = Math.max(1, Math.ceil(rows.length / pageSize));
    function update(next: AssignedArticle[]) { setRows(next); setDirty(next.some((row, i) => row.news_post_id !== articles[i].news_post_id || row.role !== articles[i].role)); }
    function move(index: number, offset: number) {
        const target = index + offset;
        if (busy || target < 0 || target >= rows.length) return;
        const next = [...rows]; [next[index], next[target]] = [next[target], next[index]]; update(next);
        setPage(Math.floor(target / pageSize) + 1);
    }
    function save() {
        const original = new Map(articles.map(row => [row.news_post_id, row.role]));
        const roles = rows.filter(row => original.get(row.news_post_id) !== row.role).map(row => ({ article_id: row.news_post_id, role: row.role }));
        const reordered = rows.some((row, i) => row.news_post_id !== articles[i].news_post_id);
        const api = createArticleApi(apiBase, edition.id);
        const input = { version: edition.version, ...(reordered ? { ordered_article_ids: rows.map(row => row.news_post_id) } : {}), ...(roles.length ? { roles } : {}) };
        ask({ title: 'Save editorial changes', description: 'Save the displayed article order and editorial roles for this edition?', confirmLabel: 'Save changes', action: () => perform(() => api.editorial(input), 'Editorial ordering and roles saved.') });
    }
    return <div className="min-w-0 space-y-4">
        <div className="grid gap-3 rounded-lg border bg-muted/30 p-3 text-sm sm:grid-cols-3"><div><p className="text-xs text-muted-foreground">Edition</p><p className="font-medium capitalize">{edition.edition_type} · {edition.status}</p></div><div><p className="text-xs text-muted-foreground">Edition period</p><p>{periodDate(edition.period_start)} – {periodDate(edition.period_end)}</p></div><div><p className="text-xs text-muted-foreground">Assignments / version</p><p className="font-medium tabular-nums">{articles.length} articles · v{edition.version}</p></div></div>
        {!editable && <p role="status" className="rounded-md border p-3 text-sm">This edition is {edition.status}. Article assignments are read-only.</p>}
        <nav aria-label="Editorial workspace sections" className="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap">{(['assigned', 'manual', 'automatic'] as const).filter(item => editable || item === 'assigned').map(item => <button key={item} type="button" aria-pressed={tab === item} disabled={busy || (dirty && item !== 'assigned')} className={tab === item ? primary : button} onClick={() => setTab(item)}>{item === 'assigned' ? 'Assigned articles' : item === 'manual' ? 'Find / assign articles' : 'Automatic selection'}</button>)}</nav>
        {tab === 'assigned' && <section className="min-w-0 space-y-3 rounded-lg border p-3 sm:p-4" aria-label="Assigned articles">
            <div className="flex flex-wrap items-start justify-between gap-2"><div><h3 className="font-semibold">Assigned articles ({rows.length})</h3><p className="text-sm text-muted-foreground">{editable ? 'Change roles and order, then save editorial changes. Remove an assignment independently.' : 'Current editorial order and roles.'}</p></div>{editable && <div className="flex flex-wrap gap-2"><button type="button" className={primary} disabled={busy || !dirty} onClick={save}>Save editorial changes</button><button type="button" className={button} disabled={busy || !dirty} onClick={() => ask({ title: 'Discard editorial edits?', description: 'Your unsaved order and role changes will be lost.', confirmLabel: 'Discard edits', destructive: true, action: () => update(articles) })}>Discard edits</button></div>}</div>
            {dirty && <p role="status" className="rounded-md border border-amber-500/60 p-2 text-sm">Unsaved editorial changes. Save or discard before assigning or removing articles.</p>}
            {rows.length === 0 ? <p className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">No articles assigned yet.{editable ? ' Open Find / assign articles or Automatic selection to begin.' : ''}</p> : <div className="divide-y rounded-md border">{rows.slice((page - 1) * pageSize, page * pageSize).map((row, offset) => {
                const index = (page - 1) * pageSize + offset;
                return <div key={row.news_post_id} className="grid min-w-0 gap-3 p-3 lg:grid-cols-[minmax(0,1fr)_10rem_auto] lg:items-center"><div className="min-w-0"><p className="[overflow-wrap:anywhere] text-sm font-medium">{row.news_title}</p><p className="[overflow-wrap:anywhere] text-xs text-muted-foreground">Position {articles[index].position} · #{row.news_post_id} · {dateText(row.published_at)}</p>{(row.status !== 'published' || !row.is_active) && <p className="text-xs text-amber-700 dark:text-amber-300">Current news status: {row.status}{!row.is_active ? ' · inactive' : ''}</p>}</div>
                    {editable ? <><RoleField label={`Role for ${row.news_title}`} value={row.role} disabled={busy} onChange={role => update(rows.map(item => item.news_post_id === row.news_post_id ? { ...item, role } : item))} /><div className="flex flex-wrap gap-2"><button type="button" className={button} aria-label={`Move ${row.news_title} up`} disabled={busy || index === 0} onClick={() => move(index, -1)}><ArrowUp className="size-4" aria-hidden="true" /></button><button type="button" className={button} aria-label={`Move ${row.news_title} down`} disabled={busy || index === rows.length - 1} onClick={() => move(index, 1)}><ArrowDown className="size-4" aria-hidden="true" /></button><button type="button" className={button + ' text-red-600 dark:text-red-400'} disabled={busy || dirty} onClick={() => { const api = createArticleApi(apiBase, edition.id); const input = { version: edition.version, article_ids: [row.news_post_id] }; ask({ title: 'Remove article assignment', description: `Remove “${Array.from(row.news_title).slice(0, 100).join('')}${Array.from(row.news_title).length > 100 ? '…' : ''}” (#${row.news_post_id}) from this edition? The original news article will not be deleted.`, confirmLabel: 'Remove assignment', destructive: true, action: () => perform(() => api.remove(input), 'Article removed from the edition.') }); }}>Remove</button></div></> : <span className="capitalize text-sm">{row.role}</span>}
                </div>;
            })}</div>}
            <Paging page={page} last={last} disabled={busy} onPage={setPage} />
        </section>}
        {editable && tab === 'manual' && <Candidates apiBase={apiBase} snapshot={snapshot} busy={busy} perform={perform} ask={ask} />}
        {editable && tab === 'automatic' && <Automatic apiBase={apiBase} snapshot={snapshot} busy={busy} perform={perform} ask={ask} />}
    </div>;
}

function Workspace({ apiBase, editionId, busy, ask, setBusy, busyRef, dirtyRef, changedRef }: { ask: Ask; apiBase: string; editionId: number; busy: boolean; setBusy: (busy: boolean) => void; busyRef: { current: boolean }; dirtyRef: { current: boolean }; changedRef: { current: boolean } }) {
    const [snapshot, setSnapshot] = useState<EditorialSnapshot | null>(null);
    const [attempt, setAttempt] = useState(0);
    const [loadError, setLoadError] = useState('');
    const [mutationError, setMutationError] = useState('');
    useEffect(() => {
        const controller = new AbortController();
        createArticleApi(apiBase, editionId).snapshot(controller.signal).then(data => { if (!controller.signal.aborted) setSnapshot(data); }).catch(e => { if (!controller.signal.aborted) setLoadError(message(e)); });
        return () => controller.abort();
    }, [apiBase, editionId, attempt]);
    function reload() { dirtyRef.current = false; setSnapshot(null); setLoadError(''); setAttempt(n => n + 1); }
    async function perform(operation: Mutation, success: string) {
        if (busyRef.current || !snapshot || snapshot.edition.status !== 'draft') return;
        busyRef.current = true; setBusy(true); setMutationError(''); changedRef.current = true;
        try { const version = await operation(); toast.success(`${success} Edition version ${version}.`); }
        catch (e) { const detail = message(e); setMutationError(detail); toast.error(detail); }
        finally { reload(); busyRef.current = false; setBusy(false); }
    }
    return <div className="min-w-0 space-y-3">
        <div className="flex flex-wrap items-center justify-between gap-2"><span className="text-sm text-muted-foreground">Editorial changes affect this edition only.</span><button type="button" className={button} disabled={busy || (!snapshot && !loadError)} onClick={() => { const refresh = () => { setMutationError(''); reload(); }; if (dirtyRef.current) ask({ title: 'Discard edits and refresh?', description: 'Unsaved editorial changes will be lost. Reload the latest edition?', confirmLabel: 'Discard and refresh', destructive: true, action: refresh }); else refresh(); }}><RefreshCw className="mr-1 inline size-4" aria-hidden="true" />Refresh articles</button></div>
        {busy && <p role="status" className="text-sm">Saving editorial changes…</p>}
        {mutationError && <p role="alert" className="rounded-md border border-red-500/60 p-3 text-sm">{mutationError}</p>}
        {loadError ? <p role="alert" className="rounded-md border p-3 text-sm">{loadError}</p> : !snapshot ? <p role="status" className="p-4 text-sm text-muted-foreground">Loading edition and assignments…</p> : <ReadyWorkspace key={attempt} apiBase={apiBase} snapshot={snapshot} busy={busy} ask={ask} perform={(op, success) => { void perform(op, success); }} setDirty={value => { dirtyRef.current = value; }} />}
    </div>;
}

export default function ArticleManagementDialog({ apiBase, edition, onSuccess }: { apiBase: string; edition: Edition; onSuccess: (message: string) => void }) {
    const [open, setOpen] = useState(false);
    const [busy, setBusy] = useState(false);
    const busyRef = useRef(false);
    const dirtyRef = useRef(false);
    const changedRef = useRef(false);
    const confirmation = useMagazineConfirmation();
    function finishOpen(next: boolean) {
        if (busyRef.current) return;
        setOpen(next); dirtyRef.current = false;
        if (!next && changedRef.current) { changedRef.current = false; onSuccess(''); }
    }
    function changeOpen(next: boolean) {
        if (busyRef.current || confirmation.isPending()) return;
        if (!next && dirtyRef.current) { confirmation.request({ title: 'Discard edits and close?', description: 'Unsaved editorial changes will be lost.', confirmLabel: 'Discard and close', destructive: true, action: () => finishOpen(false) }); return; }
        finishOpen(next);
    }
    return <Dialog open={open} onOpenChange={changeOpen}><DialogTrigger asChild><button type="button" className={primary + ' inline-flex items-center gap-1.5'}><Newspaper className="size-4" aria-hidden="true" />Manage Articles</button></DialogTrigger>
        <DialogContent className="flex max-h-[94dvh] min-w-0 flex-col gap-0 overflow-hidden p-0 sm:max-w-6xl" showCloseButton={!busy} onEscapeKeyDown={e => { if (busyRef.current || confirmation.isPending()) e.preventDefault(); }} onInteractOutside={e => e.preventDefault()}>
            <DialogHeader className="min-w-0 shrink-0 border-b p-3 pr-10 sm:p-5 sm:pr-10"><DialogTitle>Manage Articles</DialogTitle><DialogDescription className="[overflow-wrap:anywhere]">{edition.title} · {edition.edition_key}</DialogDescription></DialogHeader>
            <div className="min-h-0 min-w-0 flex-1 overflow-y-auto overscroll-contain p-3 sm:p-5" aria-busy={busy}>{open && <Workspace apiBase={apiBase} editionId={edition.id} busy={busy} ask={confirmation.request} setBusy={setBusy} busyRef={busyRef} dirtyRef={dirtyRef} changedRef={changedRef} />}</div>
            <div className="flex shrink-0 justify-end border-t p-3 sm:px-5"><button className={button + ' w-full sm:w-auto'} type="button" disabled={busy} onClick={() => changeOpen(false)}>Close workspace</button></div>
            {confirmation.dialog}
        </DialogContent>
    </Dialog>;
}
