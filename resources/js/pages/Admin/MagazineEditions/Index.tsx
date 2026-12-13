import { Head } from '@inertiajs/react';
import { BookOpen, RefreshCw } from 'lucide-react';
import { useEffect, useState } from 'react';
import toast from 'react-hot-toast';
import AppLayout from '@/layouts/app-layout';
import { createMagazineApi, MagazineApiError } from './api';
import CreateEditionDialog from './CreateEditionDialog';
import GenerationDialog from './GenerationDialog';
import MetadataDialog from './MetadataDialog';
import AuditHistoryDialog from './AuditHistoryDialog';
import ArticleManagementDialog from './ArticleManagementDialog';
import LifecycleDialog from './LifecycleDialog';
import { coverUrl, periodDate } from './presentation';
import type { Edition, EditionFilters, EditionStatus, EditionType, Pagination } from './contracts';

interface Props { apiBase: string; workspaceUrl: string; timezone: string }
type Filters = { search: string; type: string; status: string; year: string; week: string; calendar_year: string; calendar_month: string; per_page: string; page: number };
const defaults: Filters = { search: '', type: '', status: '', year: '', week: '', calendar_year: '', calendar_month: '', per_page: '20', page: 1 };
const fieldClass = 'w-full min-w-0 rounded-md border bg-background px-3 py-2 text-sm focus-visible:outline-2';
const buttonClass = 'rounded-md border px-3 py-2 text-sm font-medium hover:bg-muted focus-visible:outline-2 disabled:opacity-50';
const keys = ['search', 'type', 'status', 'year', 'week', 'calendar_year', 'calendar_month', 'per_page', 'page'] as const;
function numeric(value: string, min: number, max: number): boolean {
    return /^\d+$/.test(value) && Number(value) >= min && Number(value) <= max;
}
function readFilters(): Filters {
    const p = new URLSearchParams(window.location.search);
    const f = { ...defaults, search: (p.get('search') ?? '').slice(0, 100) };
    for (const key of ['type', 'status', 'year', 'week', 'calendar_year', 'calendar_month', 'per_page'] as const) f[key] = p.get(key) ?? defaults[key];
    if (!['weekly', 'monthly'].includes(f.type)) f.type = '';
    if (!['draft', 'published', 'archived'].includes(f.status)) f.status = '';
    if (!numeric(f.year, 1900, 9998)) f.year = '';
    if (f.type !== 'weekly' || !f.year || !numeric(f.week, 1, 53)) f.week = '';
    if (!numeric(f.calendar_year, 1900, 9998) || !numeric(f.calendar_month, 1, 12)) { f.calendar_year = ''; f.calendar_month = ''; }
    if (!['10', '20', '50', '100'].includes(f.per_page)) f.per_page = '20';
    if (numeric(p.get('page') ?? '', 1, 1000000)) f.page = Number(p.get('page'));
    return f;
}
function requestFilters(f: Filters): EditionFilters | null {
    if ((f.year && !numeric(f.year, 1900, 9998)) || (f.week && (f.type !== 'weekly' || !f.year || !numeric(f.week, 1, 53))) || ((f.calendar_year || f.calendar_month) && (!numeric(f.calendar_year, 1900, 9998) || !numeric(f.calendar_month, 1, 12)))) return null;
    const common = { search: f.search.trim() || undefined, status: (f.status || undefined) as EditionStatus | undefined, page: f.page, per_page: Number(f.per_page) };
    const period = f.week ? { type: 'weekly' as const, year: Number(f.year), week: Number(f.week) } : { type: (f.type || undefined) as EditionType | undefined, year: f.year ? Number(f.year) : undefined };
    if (f.calendar_year) {
        return { ...common, ...period, calendar_year: Number(f.calendar_year), calendar_month: Number(f.calendar_month) };
    }
    return { ...common, ...period };
}
function errorMessage(error: unknown): string {
    if (error instanceof MagazineApiError) {
        if (error.status === 401 || error.status === 419) return 'Your session has expired. Reload and sign in again.';
        if (error.status === 403) return 'You do not have permission to view Magazine Editions.';
        if (error.status === 422) return 'Invalid filters. Check the ISO week and calendar period.';
    }
    return 'Magazine Editions could not be loaded. Please try again.';
}
type State = { status: 'loading' | 'invalid' } | { status: 'error'; message: string } | { status: 'ready'; result: Pagination<Edition> };
function CoverThumbnail({ reference }: { reference: string | null }) {
    const url = coverUrl(reference);
    const [failed, setFailed] = useState(false);
    return <div className="flex aspect-[3/4] w-14 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-muted sm:w-16">
        {url && !failed ? <img src={url} alt="Edition cover" loading="lazy" decoding="async" className="size-full object-cover" onError={() => setFailed(true)} /> : <BookOpen className="size-6 text-muted-foreground" aria-label="No cover available" role="img" />}
    </div>;
}
function EditionRow({ edition, timezone, apiBase, onSuccess, onRefresh }: { edition: Edition; timezone: string; apiBase: string; onSuccess: (message: string) => void; onRefresh: () => void }) {
    return <div className="grid min-w-0 gap-2 border-b py-3 last:border-b-0 xl:grid-cols-[minmax(0,2fr)_minmax(0,0.8fr)_minmax(0,1.4fr)_minmax(0,0.8fr)_minmax(0,2fr)] xl:items-center">
        <div className="flex min-w-0 items-start gap-3"><CoverThumbnail key={edition.cover_image ?? 'none'} reference={edition.cover_image} /><div className="min-w-0"><p className="break-words font-medium">{edition.title}</p><p className="break-all text-xs text-muted-foreground">{edition.edition_key}</p></div></div>
        <p className="text-sm capitalize"><span className="xl:hidden text-muted-foreground">Type: </span>{edition.edition_type}</p>
        <p className="break-words text-sm"><span className="xl:hidden text-muted-foreground">Period: </span>{periodDate(edition.period_start)} – {periodDate(edition.period_end)}</p>
        <div><span className={`inline-flex rounded-md border px-2 py-1 text-xs font-medium capitalize ${edition.status === 'published' ? 'border-green-600/50 text-green-700 dark:text-green-300' : edition.status === 'archived' ? 'text-muted-foreground' : 'border-amber-600/50 text-amber-800 dark:text-amber-300'}`}>{edition.status}</span></div>
        <div className="flex min-w-0 flex-wrap items-center gap-2"><p className="text-sm tabular-nums">v{edition.version}</p><MetadataDialog apiBase={apiBase} editionId={edition.id} onSuccess={onSuccess} /><AuditHistoryDialog apiBase={apiBase} edition={edition} timezone={timezone} /><ArticleManagementDialog apiBase={apiBase} edition={edition} onSuccess={onSuccess} /><LifecycleDialog apiBase={apiBase} edition={edition} onSuccess={onSuccess} onRefresh={onRefresh} /></div>
    </div>;
}
export default function MagazineEditions({ apiBase, workspaceUrl, timezone }: Props) {
    const [filters, setFilters] = useState<Filters>(readFilters);
    const [state, setState] = useState<State>({ status: 'loading' });
    const [attempt, setAttempt] = useState(0);
    function change<K extends keyof Filters>(key: K, value: Filters[K]) {
        setState({ status: 'loading' });
        setFilters(previous => ({ ...previous, [key]: value, ...(key !== 'page' ? { page: 1 } : {}), ...((key === 'type' || key === 'year') ? { week: '' } : {}) }));
    }
    useEffect(() => {
        const onPop = () => { setState({ status: 'loading' }); setFilters(readFilters()); };
        window.addEventListener('popstate', onPop);
        return () => window.removeEventListener('popstate', onPop);
    }, []);
    useEffect(() => {
        const controller = new AbortController();
        const params = requestFilters(filters);
        if (!params) { setState({ status: 'invalid' }); return; }
        setState({ status: 'loading' });
        const timer = window.setTimeout(() => {
            const url = new URL(window.location.href);
            for (const key of keys) {
                url.searchParams.delete(key);
                if (filters[key] !== defaults[key] && filters[key] !== '') url.searchParams.set(key, String(filters[key]));
            }
            window.history.replaceState(window.history.state, '', url);
            createMagazineApi(apiBase).list(params, controller.signal).then(result => {
                if (controller.signal.aborted) return;
                if (filters.page > result.last_page) { setFilters(previous => ({ ...previous, page: result.last_page })); return; }
                setState({ status: 'ready', result });
            }).catch(error => { if (!controller.signal.aborted) setState({ status: 'error', message: errorMessage(error) }); });
        }, 300);
        return () => { window.clearTimeout(timer); controller.abort(); };
    }, [apiBase, filters, attempt]);
    const active = Boolean(filters.search || filters.type || filters.status || filters.year || filters.week || filters.calendar_year || filters.calendar_month);
    const refresh = () => { setState({ status: 'loading' }); setAttempt(v => v + 1); };
    return <AppLayout breadcrumbs={[{ title: 'Magazine Editions', href: workspaceUrl }]}>
        <Head title="Magazine Editions" />
        <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
            <header className="flex flex-wrap items-start justify-between gap-3"><div><h1 className="text-2xl font-semibold">Magazine Editions</h1><p className="text-sm text-muted-foreground">Weekly and monthly editions · {timezone}</p></div><div className="flex flex-wrap gap-2"><GenerationDialog apiBase={apiBase} onSuccess={message => { if (message) toast.success(message); refresh(); }} /><CreateEditionDialog apiBase={apiBase} onSuccess={message => { if (message) toast.success(message); refresh(); }} /><button type="button" className={buttonClass} onClick={refresh} disabled={state.status === 'loading'}><RefreshCw className="mr-2 inline size-4" aria-hidden="true" />Refresh</button></div></header>
            <section className="rounded-lg border bg-card p-4"><p className="text-sm text-muted-foreground">{active ? 'Matching editions' : 'Total editions'}</p><p className="text-3xl font-semibold tabular-nums">{state.status === 'ready' ? state.result.total : '—'}</p></section>
            <section className="grid min-w-0 gap-3 rounded-lg border bg-card p-4 sm:grid-cols-2 lg:grid-cols-3" aria-label="Edition filters">
                <label className="min-w-0 text-sm sm:col-span-2 lg:col-span-3">Search title or edition key<input className={fieldClass} maxLength={100} value={filters.search} onChange={e => change('search', e.target.value)} placeholder="Search editions…" /></label>
                <label className="text-sm">Type<select className={fieldClass} value={filters.type} onChange={e => change('type', e.target.value)}><option value="">All types</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option></select></label>
                <label className="text-sm">Status<select className={fieldClass} value={filters.status} onChange={e => change('status', e.target.value)}><option value="">All statuses</option>{['draft', 'published', 'archived'].map(v => <option key={v} value={v}>{v}</option>)}</select></label>
                <label className="text-sm">Edition year (ISO for weekly)<input className={fieldClass} type="number" min={1900} max={9998} value={filters.year} onChange={e => change('year', e.target.value)} /></label>
                <label className="text-sm">ISO week<input className={fieldClass} type="number" min={1} max={53} disabled={filters.type !== 'weekly' || !filters.year} value={filters.week} onChange={e => change('week', e.target.value)} /></label>
                <label className="text-sm">Calendar overlap year<input className={fieldClass} type="number" min={1900} max={9998} value={filters.calendar_year} onChange={e => change('calendar_year', e.target.value)} /></label>
                <label className="text-sm">Calendar overlap month<select className={fieldClass} value={filters.calendar_month} onChange={e => change('calendar_month', e.target.value)}><option value="">Any</option>{Array.from({ length: 12 }, (_, i) => <option key={i} value={i + 1}>{i + 1}</option>)}</select></label>
                <label className="text-sm">Rows per page<select className={fieldClass} value={filters.per_page} onChange={e => change('per_page', e.target.value)}>{[10, 20, 50, 100].map(v => <option key={v}>{v}</option>)}</select></label>
                <button type="button" className={buttonClass + ' self-end'} onClick={() => { setState({ status: 'loading' }); setFilters({ ...defaults }); }}>Reset filters</button>
            </section>
            <section className="min-w-0 rounded-lg border bg-card p-4" aria-busy={state.status === 'loading'}><h2 className="mb-3 text-lg font-semibold">Edition listing</h2>
                {state.status === 'invalid' && <p role="alert" className="text-sm">Enter a valid year and both calendar overlap fields, or clear them.</p>}
                {state.status === 'loading' && <div role="status" className="grid gap-3 py-4"><span className="text-sm text-muted-foreground">Loading editions…</span>{[1, 2, 3].map(n => <div key={n} aria-hidden="true" className="h-20 rounded-md bg-muted motion-safe:animate-pulse" />)}</div>}
                {state.status === 'error' && <div role="alert" className="text-sm">{state.message} <button type="button" className={buttonClass} onClick={refresh}>Retry</button></div>}
                {state.status === 'ready' && <><p role="status" className="mb-2 text-sm text-muted-foreground">{state.result.total} results</p>{state.result.data.length === 0 ? <div className="flex flex-col items-center gap-2 py-10 text-center"><BookOpen className="size-8 text-muted-foreground" aria-hidden="true" /><p>{active ? 'No matching editions' : 'No editions yet'}</p>{active && <button type="button" className={buttonClass} onClick={() => { setState({ status: 'loading' }); setFilters({ ...defaults }); }}>Clear filters</button>}</div> : <><div className="hidden gap-2 border-b pb-2 text-sm font-medium xl:grid xl:grid-cols-[minmax(0,2fr)_minmax(0,0.8fr)_minmax(0,1.4fr)_minmax(0,0.8fr)_minmax(0,2fr)]"><span>Edition</span><span>Type</span><span>Period</span><span>Status</span><span>Version / Actions</span></div>{state.result.data.map(edition => <EditionRow key={edition.id} edition={edition} timezone={timezone} apiBase={apiBase} onRefresh={refresh} onSuccess={message => { if (message) toast.success(message); refresh(); }} />)}</>}
                    <nav aria-label="Edition pagination" className="mt-4 flex flex-wrap items-center gap-2"><span className="mr-auto text-sm">Page {state.result.current_page} of {state.result.last_page}</span><button type="button" className={buttonClass} disabled={filters.page <= 1} onClick={() => change('page', filters.page - 1)}>Previous</button><button type="button" className={buttonClass} disabled={filters.page >= Math.min(state.result.last_page, 1000000)} onClick={() => change('page', filters.page + 1)}>Next</button></nav></>}
            </section>
        </div>
    </AppLayout>;
}
