import { useEffect, useRef, useState } from 'react';
import toast from 'react-hot-toast';
import { useMagazineConfirmation } from './useMagazineConfirmation';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { createMagazineApi, MagazineApiError } from './api';
import type { Edition, MetadataField, MetadataInput } from './contracts';

const dateLabel = (value: string) => { const date = new Date(value); return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Dhaka', day: 'numeric', month: 'long', year: 'numeric' }).format(date); };
const fields = ['title', 'slug', 'description', 'cover_image'] as const;
const labels: Record<MetadataField, string> = { title: 'Title', slug: 'Slug', description: 'Description', cover_image: 'Existing cover image reference' };
const limits: Record<MetadataField, number> = { title: 255, slug: 191, description: 60000, cover_image: 255 };
const button = 'rounded-md border px-3 py-2 text-sm font-medium disabled:opacity-50 focus-visible:outline-2';
const fieldClass = 'w-full min-w-0 rounded-md border bg-background px-3 py-2 text-sm';
type Form = Record<MetadataField, string>;
function values(row: Edition): Form { return { title: row.title, slug: row.slug, description: row.description ?? '', cover_image: row.cover_image ?? '' }; }
export default function MetadataDialog({ apiBase, editionId, onSuccess }: { apiBase: string; editionId: number; onSuccess: (message: string) => void }) {
    const [file, setFile] = useState<File | null>(null);
    const [preview, setPreview] = useState('');
    const [fileError, setFileError] = useState('');
    const picker = useRef<HTMLInputElement>(null);
    useEffect(() => { if (!file) { setPreview(''); return; } const url = URL.createObjectURL(file); setPreview(url); return () => URL.revokeObjectURL(url); }, [file]);
    const [open, setOpen] = useState(false);
    const [row, setRow] = useState<Edition | null>(null);
    const [form, setForm] = useState<Form | null>(null);
    const [attempt, setAttempt] = useState(0);
    const [loading, setLoading] = useState(false);
    const [busy, setBusy] = useState(false);
    const [blocked, setBlocked] = useState(false);
    const [error, setError] = useState('');
    const [errors, setErrors] = useState<Record<string, string[]>>({});
    const submitting = useRef(false);
    useEffect(() => {
        if (!open) return;
        const controller = new AbortController();
        setLoading(true);
        createMagazineApi(apiBase).show(editionId, controller.signal).then(({ data }) => {
            if (controller.signal.aborted) return;
            setFile(null); setFileError(''); setRow(data); setForm(values(data)); setBlocked(false); setError(''); setErrors({});
        }).catch(() => { if (!controller.signal.aborted) { setBlocked(true); setError('Edition could not be loaded. Retry or close.'); } }).finally(() => { if (!controller.signal.aborted) setLoading(false); });
        return () => controller.abort();
    }, [open, apiBase, editionId, attempt]);
    const confirmation = useMagazineConfirmation();
    function finishOpen(next: boolean) {
        if (submitting.current) return;
        setFile(null); setFileError(''); setRow(null); setForm(null); setError(''); setErrors({}); setBlocked(false); setOpen(next);
    }
    const dirty = Boolean(file || (row && form && fields.some(key => form[key] !== values(row)[key])));
    function changeOpen(next: boolean) {
        if (submitting.current || confirmation.isPending()) return;
        if (!next && dirty) { confirmation.request({ title: 'Discard metadata changes?', description: 'Unsaved metadata and cover changes will be lost.', confirmLabel: 'Discard and close', destructive: true, action: () => finishOpen(false) }); return; }
        finishOpen(next);
    }
    function selectFile(next: File | undefined) {
        if (!next || busy || blocked || loading) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(next.type) || next.size > 5 * 1024 * 1024 || next.size === 0) { setFileError('Choose a JPG, PNG or WebP image up to 5 MB.'); return; }
        setFileError(''); setFile(next);
    }
    const valid = Boolean(form && form.title.trim() && /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(form.slug) && fields.every(key => form[key].length <= limits[key]));
    async function save() {
        if (!row || !form || !valid || !dirty || blocked || loading || submitting.current || confirmation.isPending()) return;
        const input: MetadataInput = { version: row.version };
        if (form.title !== row.title) input.title = form.title.trim();
        if (row.status === 'draft' && form.slug !== row.slug) input.slug = form.slug;
        if (form.description !== (row.description ?? '')) input.description = form.description === '' ? null : form.description;
        if (!file && form.cover_image !== (row.cover_image ?? '')) input.cover_image = form.cover_image.trim() || null;
        submitting.current = true; setBusy(true); setError(''); setErrors({});
        try {
            const { data } = await (file ? createMagazineApi(apiBase).updateCover(editionId, input, file) : createMagazineApi(apiBase).update(editionId, input));
            setFile(null); setFileError(''); setOpen(false);
            onSuccess(data.version === row.version ? 'No metadata changes saved.' : `Edition metadata saved (version ${data.version}).`);
        } catch (e) {
            toast.error('Metadata save could not be completed. Review the message in the editor.');
            if (e instanceof MagazineApiError) {
                setErrors(e.errors);
                if (e.code === 'stale_version') { setBlocked(true); setError('Another administrator changed this edition. Your unsaved values are retained below. Reload latest to discard them and review the current version.'); }
                else if (e.status === 422 || e.code === 'slug_conflict') setError('Metadata rejected. Check the fields and try again.');
                else { setBlocked(true); setError('Save could not be confirmed. Reload latest before retrying. If your session expired, sign in again.'); }
            } else { setBlocked(true); setError('Save could not be confirmed. Reload latest before retrying.'); }
        } finally { submitting.current = false; setBusy(false); }
    }
    return <Dialog open={open} onOpenChange={changeOpen}>
        <DialogTrigger asChild><button type="button" className={button}>Edit metadata</button></DialogTrigger>
        <DialogContent className="flex max-h-[90dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-2xl" showCloseButton={!busy} onEscapeKeyDown={e => { if (submitting.current || confirmation.isPending()) e.preventDefault(); }} onInteractOutside={e => { if (submitting.current || confirmation.isPending()) e.preventDefault(); }}>
            <DialogHeader className="shrink-0 border-b p-5 pr-10"><DialogTitle>Edit Magazine Metadata</DialogTitle><DialogDescription>Edition identity, period and publication status are read-only. Changes are version checked and audited.</DialogDescription></DialogHeader><div className="min-h-0 flex-1 overflow-y-auto p-5 space-y-4">
            {loading && <p role="status">Loading edition…</p>}
            {row && form && <div className="grid min-w-0 gap-3" aria-busy={busy || loading}>
                <div className="rounded-md border p-3 text-sm break-words"><p>{row.edition_key}</p><p>{dateLabel(row.period_start)} – {dateLabel(row.period_end)} (Asia/Dhaka)</p><p className="capitalize">{row.status} · Version {row.version}</p></div>
                {fields.filter(key => key !== 'cover_image').map(key => <label key={key} className="grid min-w-0 gap-1 text-sm">{labels[key]}
                    {key === 'description' ? <textarea className={fieldClass} rows={4} maxLength={limits[key]} value={form[key]} disabled={busy || loading || blocked} onChange={e => setForm(previous => previous ? { ...previous, [key]: e.target.value } : previous)} /> : <input className={fieldClass} maxLength={limits[key]} value={form[key]} disabled={busy || loading || blocked || (key === 'slug' && row.status !== 'draft')} onChange={e => setForm(previous => previous ? { ...previous, [key]: e.target.value } : previous)} />}
                    {errors[key]?.map((message, i) => <span key={i} className="text-destructive break-words">{message}</span>)}
                </label>)}
                <section className="grid gap-2 rounded-md border p-3">
                    <h3 className="font-medium">Magazine cover image</h3>
                    {(preview || form.cover_image) && <img className="max-h-64 max-w-full rounded object-contain" alt="Magazine cover preview" src={preview || ( /^magazine-covers\/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)$/i.test(form.cover_image) ? '/storage/' + form.cover_image : undefined)} />}
                    <div className="rounded-md border-2 border-dashed p-4 text-center" onDragOver={e => e.preventDefault()} onDrop={e => { e.preventDefault(); selectFile(e.dataTransfer.files[0]); }}>
                        <p className="text-sm">Drag and drop a cover image</p>
                        <input ref={picker} type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" aria-label="Choose cover image" disabled={busy || loading || blocked} onChange={e => { selectFile(e.target.files?.[0]); e.target.value = ''; }} />
                        <button type="button" className={button} disabled={busy || loading || blocked} onClick={() => picker.current?.click()}>{file || form.cover_image ? 'Replace image' : 'Choose image'}</button>
                        <p className="text-xs text-muted-foreground">JPG, PNG, WebP · 5 MB · Recommended portrait 1200 × 1600</p>
                    </div>
                    {(file || form.cover_image) && <button type="button" className={button} disabled={busy || loading || blocked} onClick={() => { setFile(null); setFileError(''); setForm(previous => previous ? { ...previous, cover_image: '' } : previous); }}>Remove image</button>}
                    {file && <p className="text-sm break-all">{file.name} — uploaded only when you save.</p>}
                    {busy && file && <progress aria-label="Uploading and saving cover" className="w-full" />}
                    {fileError && <p role="alert" className="text-sm text-destructive">{fileError}</p>}
                    {[...(errors.cover_file ?? []), ...(errors.cover_image ?? [])].map((message, i) => <p key={i} className="text-sm text-destructive">{message}</p>)}
                </section><p className="text-xs text-muted-foreground">Slugs of published or archived editions cannot change.</p>
            </div>}
            {error && <p role="alert" className="text-sm text-destructive break-words">{error}</p>}
            {blocked && <button type="button" className={button} disabled={loading || busy} onClick={() => { const reload = () => { setFile(null); setRow(null); setForm(null); setAttempt(v => v + 1); }; if (dirty) confirmation.request({ title: 'Discard values and reload?', description: 'Unsaved metadata and cover changes will be lost.', confirmLabel: 'Discard and reload', destructive: true, action: reload }); else reload(); }}>Reload latest (discard unsaved values)</button>}
            </div><DialogFooter className="shrink-0 border-t p-5"><button type="button" className={button} disabled={busy} onClick={() => changeOpen(false)}>Cancel</button><button type="button" className={button + ' bg-primary text-primary-foreground'} disabled={!valid || !dirty || blocked || loading || busy} onClick={() => void save()}>{busy ? 'Saving…' : 'Save metadata'}</button></DialogFooter>
            {confirmation.dialog}
        </DialogContent>
    </Dialog>;
}
