import { useEffect, useRef, useState } from 'react';
import { Dialog, DialogContent, DialogTitle, DialogDescription } from '@/components/ui/dialog';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';

interface Design {
    key: string;
    name: string;
    description: string;
    status: string;
    capabilities: string[];
    settings: Record<string, boolean> | null;
}

interface Props {
    selectionVersion: number | null;
    selectedDesign: string | null;
    resolvedDesign: string;
    availableDesigns: Design[];
}

const label = (value: string) => value.replace(/[-_]/g, ' ').replace(/^./, (letter) => letter.toUpperCase());

function DesignThumbnail({ design }: { design: Design }) {
    const classic = design.key === 'classic-news';
    const magazine = design.key === 'magazine-edition';
    return (
        <figure className="overflow-hidden rounded-lg border bg-muted/30">
            {classic || magazine ? (
                <svg viewBox="0 0 480 270" role="img" aria-label={classic ? 'Classic news layout: masthead, lead story, sidebar and news grid' : 'Magazine layout concept: banners, category navigation, edition selector and advertising sidebar'} className="block h-auto w-full" xmlns="http://www.w3.org/2000/svg">
                    <rect width="480" height="270" fill="#f8fafc" />
                    <rect x="16" y="12" width="448" height="25" rx="3" fill="#991b1b" />
                    <rect x="176" y="19" width="128" height="10" rx="2" fill="#ffffff" />
                    <rect x="16" y="42" width="448" height="12" rx="2" fill="#334155" />
                    <rect x="16" y="60" width="448" height="23" rx="3" fill="#e2e8f0" />
                    {classic ? (
                        <g>
                            <rect x="16" y="91" width="280" height="91" rx="4" fill="#cbd5e1" />
                            <rect x="25" y="100" width="151" height="73" rx="3" fill="#64748b" />
                            {[0, 1, 2, 3].map((i) => <rect key={i} x="185" y={106 + i * 15} width={i === 3 ? 65 : 100} height="7" rx="2" fill="#475569" />)}
                            {[0, 1, 2].map((i) => <g key={i}><rect x="306" y={91 + i * 31} width="48" height="26" rx="2" fill="#94a3b8" /><rect x="361" y={96 + i * 31} width="103" height="6" rx="2" fill="#475569" /><rect x="361" y={108 + i * 31} width="75" height="5" rx="2" fill="#94a3b8" /></g>)}
                            {[0, 1, 2, 3].map((i) => <g key={i}><rect x={16 + i * 114} y="192" width="106" height="45" rx="3" fill="#94a3b8" /><rect x={16 + i * 114} y="244" width="96" height="7" rx="2" fill="#475569" /><rect x={16 + i * 114} y="256" width="66" height="5" rx="2" fill="#cbd5e1" /></g>)}
                        </g>
                    ) : (
                        <g>
                            <rect x="16" y="89" width="448" height="22" rx="3" fill="#e2e8f0" />
                            <rect x="16" y="119" width="94" height="143" rx="3" fill="#e2e8f0" />
                            {Array.from({ length: 7 }, (_, i) => <rect key={i} x="26" y={129 + i * 18} width="72" height="7" rx="2" fill="#64748b" />)}
                            <rect x="118" y="119" width="232" height="22" rx="3" fill="#991b1b" />
                            {[0, 1, 2].map((i) => <rect key={i} x={127 + i * 74} y="125" width="64" height="10" rx="2" fill="#ffffff" />)}
                            <rect x="118" y="149" width="232" height="70" rx="3" fill="#94a3b8" />
                            <rect x="118" y="226" width="232" height="36" rx="3" fill="#e2e8f0" />
                            {[0, 1, 2].map((i) => <rect key={i} x="358" y={119 + i * 49} width="106" height="45" rx="3" fill="#cbd5e1" />)}
                        </g>
                    )}
                </svg>
            ) : (
                <div className="flex aspect-video items-center justify-center p-4 text-center text-sm text-muted-foreground">No design illustration available.</div>
            )}
            <figcaption className="border-t px-3 py-2 text-xs text-muted-foreground">{classic ? 'Classic layout illustration' : magazine ? 'Proposed magazine layout — concept only' : 'Thumbnail unavailable'}. Not a live preview.</figcaption>
        </figure>
    );
}

interface HistoryEvent {
    id: number;
    previous_layout: string;
    new_layout: string;
    user_id: number;
    action: string;
    previous_version: number;
    new_version: number;
    restored_from_id: number | null;
    created_at: string;
}
interface HistoryResponse {
    version: number;
    history: { data: HistoryEvent[]; current_page: number; last_page: number };
}
type Confirmation = { target: string; version: number; historyId?: number };
const endpoint = '/admin/homepage-designs';
const control = 'rounded-md border px-4 py-2 text-sm font-medium disabled:cursor-not-allowed disabled:opacity-50';

export default function Index({ selectedDesign, resolvedDesign, availableDesigns, selectionVersion }: Props) {
    const [history, setHistory] = useState<HistoryResponse | null>(null);
    const [page, setPage] = useState(1);
    const [revision, setRevision] = useState(0);
    const [loading, setLoading] = useState(true);
    const [historyError, setHistoryError] = useState('');
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');
    const [blocked, setBlocked] = useState(false);
    const [pending, setPending] = useState<Confirmation | null>(null);
    const [busy, setBusy] = useState(false);
    const [pendingSetting, setPendingSetting] = useState<string | null>(null);
    const lock = useRef(false);
    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);
        setHistory(null);
        setHistoryError('');
        fetch(`${endpoint}/history?page=${page}`, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' }, signal: controller.signal })
            .then(async (response) => {
                if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) throw new Error('History could not be loaded. Check your session and try again.');
                const data = await response.json() as HistoryResponse;
                if (!Number.isSafeInteger(data.version) || !Array.isArray(data.history?.data) || !Number.isSafeInteger(data.history.last_page) || data.history.current_page !== page) throw new Error('Invalid history response.');
                if (!controller.signal.aborted) setHistory(data);
            })
            .catch(() => { if (!controller.signal.aborted) setHistoryError('History unavailable. Retry or refresh your session.'); })
            .finally(() => { if (!controller.signal.aborted) setLoading(false); });
        return () => controller.abort();
    }, [page, revision, selectionVersion]);
    const stale = history !== null && history.version !== selectionVersion;
    const canSelect = (key: string) => !busy && pendingSetting === null && !blocked && !stale && selectionVersion !== null && Number.isSafeInteger(selectionVersion) && selectionVersion > 0 && key !== selectedDesign && availableDesigns.some((design) => design.key === key && design.status === 'ready');
    const open = (target: string, historyId?: number) => {
        if (selectionVersion === null || !canSelect(target)) return;
        setMessage(''); setError(''); setPending({ target, version: selectionVersion, historyId });
    };
    const submit = () => {
        if (!pending || lock.current || !canSelect(pending.target) || pending.version !== selectionVersion) return;
        lock.current = true; setBusy(true); setError('');
        const restore = pending.historyId !== undefined;
        router.post(`${endpoint}/${restore ? 'restore' : 'activate'}`, restore ? { history_id: pending.historyId!, version: pending.version } : { layout: pending.target, version: pending.version }, {
            preserveScroll: true,
            onSuccess: () => { setPending(null); setMessage(restore ? 'Restoration request completed.' : 'Activation request completed.'); setPage(1); setRevision((value) => value + 1); },
            onError: (errors) => { setPending(null); setError(Object.values(errors).join(' ') || 'Selection could not be saved.'); setBlocked(true); },
            onCancel: () => { setPending(null); setBlocked(true); setError('Request cancelled. Refresh to verify the stored selection.'); },
            onFinish: () => { lock.current = false; setBusy(false); },
        });
    };

    const updateSetting = (design: Design, setting: string, enabled: boolean) => {
        if (busy || pendingSetting !== null || design.settings === null || design.status !== 'ready') return;
        setPendingSetting(`${design.key}:${setting}`);
        setMessage('');
        setError('');
        router.put(`${endpoint}/settings`, { layout: design.key, setting, enabled: !enabled }, {
            preserveScroll: true,
            onSuccess: () => setMessage(`${label(setting)} saved for ${design.name}.`),
            onError: (errors) => setError(Object.values(errors).join(' ') || 'Homepage configuration could not be saved.'),
            onFinish: () => setPendingSetting(null),
        });
    };

    const name = (key: string | null) => availableDesigns.find((design) => design.key === key)?.name ?? key ?? 'None';
    return (
        <AppLayout breadcrumbs={[{ title: 'Homepage Designs', href: '/admin/homepage-designs' }]}>
            <Head title="Homepage Design Manager" />
            <main className="mx-auto w-full min-w-0 max-w-7xl space-y-6 p-4 sm:p-6">
                <header className="space-y-2">
                    <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">Homepage Design Manager</h1>
                    <p className="text-sm text-muted-foreground">Manage stored homepage selection and review activation history.</p>
                </header>
                <div className="grid gap-4 sm:grid-cols-2">
                    <section className="min-w-0 rounded-xl border bg-card p-5">
                        <p className="text-sm text-muted-foreground">Stored selection</p>
                        <h2 className="mt-2 break-words text-xl font-semibold">{name(selectedDesign)}</h2>
                    </section>
                    <section className="min-w-0 rounded-xl border bg-card p-5">
                        <p className="text-sm text-muted-foreground">Resolved design</p>
                        <h2 className="mt-2 break-words text-xl font-semibold">{name(resolvedDesign)}</h2>
                    </section>
                </div>
                {selectedDesign !== resolvedDesign && <p role="status" className="rounded-lg border border-amber-500/40 bg-amber-500/10 p-4 text-sm">The resolver is using a fallback layout. The stored selection has not been changed.</p>}
                <p className="rounded-lg border bg-muted/40 p-4 text-sm">Activate a design to use it on the public homepage. Use each design's switches to control category navigation, lead content, ticker, edition selection and advertisements.</p>
                <p className="text-sm">Selection version: {selectionVersion ?? 'Unavailable'}</p>
                {message && <p role="status" className="rounded-lg border p-3 text-sm">{message}</p>}
                {error && <p role="alert" className="rounded-lg border border-destructive p-3 text-sm">{error}</p>}
                {(blocked || stale || selectionVersion == null) && <div role="status" className="space-y-2 rounded-lg border p-3 text-sm"><p>Refresh the manager before making another selection.</p><button type="button" className={control} disabled={busy} onClick={() => window.location.reload()}>Refresh manager</button></div>}
                <h2 className="text-lg font-semibold">Available designs ({availableDesigns.length})</h2>
                <div className="grid gap-4 lg:grid-cols-2">
                    {availableDesigns.map((design) => (
                        <article key={design.key} className={`min-w-0 space-y-5 rounded-xl border bg-card p-4 sm:p-5 ${design.key === selectedDesign ? 'ring-2 ring-primary' : ''}`}>
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <h3 className="text-xl font-semibold">{design.name}</h3>
                                <span className="rounded-full border px-3 py-1 text-xs font-medium">{label(design.status)}</span>
                            </div>
                            <DesignThumbnail design={design} />
                            {design.key === 'classic-news' && design.status === 'ready' ? (
                                <a href={`/admin/homepage-designs/${design.key}/preview`} target="_blank" rel="noopener noreferrer" className="inline-flex rounded-md border px-4 py-2 text-sm font-medium">Preview (new tab)</a>
                            ) : <p className="text-sm text-muted-foreground">Preview unavailable.</p>}
                            <button type="button" className={`${control} block w-full`} disabled={!canSelect(design.key) || pending !== null} onClick={() => open(design.key)}>{design.key === selectedDesign ? 'Currently selected' : design.status !== 'ready' ? 'Activation unavailable' : 'Activate design'}</button>
                            <p className="text-sm text-muted-foreground">{design.description}</p>
                            <div className="flex flex-wrap gap-2 text-xs">
                                {design.key === selectedDesign && <span className="rounded-md bg-primary px-2 py-1 text-primary-foreground">Selected</span>}
                                {design.key === resolvedDesign && <span className="rounded-md bg-muted px-2 py-1">Resolved</span>}
                            </div>
                            <section className="space-y-2 border-t pt-4">
                                <h4 className="text-sm font-semibold">Capabilities</h4>
                                <div className="flex flex-wrap gap-2">{design.capabilities.map((capability) => <span key={capability} className="rounded-md border px-2 py-1 text-xs">{label(capability)}</span>)}</div>
                            </section>
                            <section className="space-y-2 border-t pt-4">
                                <h4 className="text-sm font-semibold">Configuration</h4>
                                {design.settings === null ? <p className="text-sm text-muted-foreground">Configuration unavailable.</p> : (
                                    <dl className="divide-y">{Object.entries(design.settings).map(([key, enabled]) => (
                                        <div key={key} className="flex flex-wrap items-center justify-between gap-3 py-2 text-sm">
                                            <dt>{label(key)}</dt>
                                            <dd className="flex items-center gap-3">
                                                <span className="min-w-16 text-right font-medium">{enabled ? 'Enabled' : 'Disabled'}</span>
                                                <button
                                                    type="button"
                                                    role="switch"
                                                    aria-checked={enabled}
                                                    aria-label={`${label(key)}: ${enabled ? 'Enabled' : 'Disabled'}`}
                                                    disabled={busy || pendingSetting !== null || design.status !== 'ready'}
                                                    onClick={() => updateSetting(design, key, enabled)}
                                                    className={`relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-50 ${enabled ? 'bg-primary' : 'bg-muted-foreground/40'}`}
                                                >
                                                    <span aria-hidden="true" className={`inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform ${enabled ? 'translate-x-6' : 'translate-x-1'}`} />
                                                </button>
                                            </dd>
                                        </div>
                                    ))}</dl>
                                )}
                            </section>
                        </article>
                    ))}
                </div>
                <section className="min-w-0 space-y-4 rounded-xl border bg-card p-4 sm:p-5" aria-labelledby="activation-history">
                    <div className="flex flex-wrap items-center justify-between gap-2"><h2 id="activation-history" className="text-lg font-semibold">Activation history</h2><button type="button" className={control} disabled={loading || busy} onClick={() => setRevision((value) => value + 1)}>Refresh history</button></div>
                    {loading && <p role="status">Loading history…</p>}
                    {historyError && <p role="alert" className="text-sm">{historyError}</p>}
                    {!loading && history && <>
                        {history.history.data.length === 0 && <p className="text-sm text-muted-foreground">No activation history on this page.</p>}
                        <div className="space-y-3">{history.history.data.map((event) => <article key={event.id} className="min-w-0 space-y-2 rounded-lg border p-3 text-sm">
                            <p className="font-semibold break-words">{name(event.previous_layout)} → {name(event.new_layout)}</p>
                            <p className="break-words text-muted-foreground">{label(event.action)} · Version {event.previous_version} → {event.new_version} · Actor #{event.user_id}</p>
                            <p className="break-words text-muted-foreground">{event.created_at}{event.restored_from_id !== null && ` · Restored from #${event.restored_from_id}`}</p>
                            <button type="button" className={control} disabled={!canSelect(event.previous_layout) || pending !== null || !Number.isSafeInteger(event.id) || event.id < 1} onClick={() => open(event.previous_layout, event.id)}>Restore previous design</button>
                        </article>)}</div>
                        <div className="flex flex-wrap items-center gap-2"><button type="button" className={control} disabled={page <= 1 || busy} onClick={() => setPage((value) => value - 1)}>Previous</button><span className="text-sm">Page {page} of {history.history.last_page}</span><button type="button" className={control} disabled={page >= Math.min(history.history.last_page, 100000) || busy} onClick={() => setPage((value) => value + 1)}>Next</button></div>
                    </>}
                </section>
                <Dialog open={pending !== null} onOpenChange={(value) => { if (!value && !lock.current) setPending(null); }}>
                    <DialogContent onEscapeKeyDown={(event) => { if (lock.current) event.preventDefault(); }} onInteractOutside={(event) => { if (lock.current) event.preventDefault(); }}>
                        <DialogTitle>Confirm {pending?.historyId !== undefined ? 'restoration' : 'activation'}</DialogTitle>
                        <DialogDescription>Update the stored homepage selection and record an audit event.</DialogDescription>
                        {pending && <div className="space-y-3 text-sm"><p className="break-words">Current: {name(selectedDesign)}</p><p className="break-words">Proposed: {name(pending.target)}</p><p>Expected version: {pending.version}</p><div className="flex flex-wrap justify-end gap-2"><button type="button" className={control} disabled={busy} onClick={() => setPending(null)}>Cancel</button><button type="button" className={`${control} bg-primary text-primary-foreground`} disabled={!canSelect(pending.target) || pending.version !== selectionVersion} onClick={submit}>{busy ? 'Saving…' : 'Confirm'}</button></div></div>}
                    </DialogContent>
                </Dialog>
            </main>
        </AppLayout>
    );
}
