import { Head, Link, router, usePage } from '@inertiajs/react'
import { useEffect, useRef, useState, type FormEvent } from 'react'

import AppLayout from '@/layouts/app-layout'

declare function route(name: string, params?: string | number | Record<string, unknown>): string

type Status = 'pending' | 'approved' | 'rejected' | 'hidden'
type FilterStatus = Status | 'all'
type Action = Exclude<Status, 'pending'>
type Comment = {
    id: number
    guest_name: string
    guest_email: string
    body: string
    status: Status
    parent_id: number | null
    parent_name: string | null
    created_at: string | null
    reviewed_at: string | null
    reviewer_name: string | null
    news: { id: number; title: string; slug: string } | null
}
type PaginationLink = { url: string | null; label: string; active: boolean }
type PaginatedComments = {
    data: Comment[]
    current_page: number
    last_page: number
    total: number
    from: number | null
    to: number | null
    links: PaginationLink[]
}
type Filters = {
    status: FilterStatus
    search: string
    news_post_id: number | null
    reviewed_by: number | null
    date_from: string | null
    date_to: string | null
}
type Statistics = Record<Status | 'total', number>
type Props = {
    comments: PaginatedComments
    filters: Filters
    statistics: Statistics
    newsPosts: { id: number; title: string }[]
    moderators: { id: number; name: string }[]
    permissions: { canModerate: boolean; canDelete: boolean }
}
type FilterForm = {
    status: FilterStatus
    search: string
    news_post_id: string
    reviewed_by: string
    date_from: string
    date_to: string
}
type Confirmation =
    | { kind: 'single'; action: Action; commentId: number; name: string }
    | { kind: 'bulk'; action: Action; ids: number[] }

const labels: Record<FilterStatus, string> = {
    all: 'সব মন্তব্য',
    pending: 'অপেক্ষমাণ',
    approved: 'অনুমোদিত',
    rejected: 'প্রত্যাখ্যাত',
    hidden: 'লুকানো',
}
const actionLabels: Record<Action, string> = {
    approved: 'অনুমোদন',
    rejected: 'প্রত্যাখ্যান',
    hidden: 'লুকানো',
}
const statusStyle: Record<Status, string> = {
    pending: 'bg-amber-50 text-amber-700 ring-amber-200',
    approved: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    rejected: 'bg-rose-50 text-rose-700 ring-rose-200',
    hidden: 'bg-slate-100 text-slate-700 ring-slate-200',
}
const actionStyle: Record<Action, string> = {
    approved: 'bg-emerald-700 hover:bg-emerald-800',
    rejected: 'bg-rose-700 hover:bg-rose-800',
    hidden: 'bg-slate-800 hover:bg-slate-900',
}
const inputClass = 'block w-full min-w-0 rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10'
const filterKeys: FilterStatus[] = ['all', 'pending', 'approved', 'rejected', 'hidden']

function initialForm(filters: Filters): FilterForm {
    return {
        status: filters.status,
        search: filters.search ?? '',
        news_post_id: filters.news_post_id?.toString() ?? '',
        reviewed_by: filters.reviewed_by?.toString() ?? '',
        date_from: filters.date_from ?? '',
        date_to: filters.date_to ?? '',
    }
}
function formatDate(value: string | null): string {
    if (!value) return '—'
    const date = new Date(value)
    return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat('bn-BD', { dateStyle: 'medium', timeStyle: 'short' }).format(date)
}
function pageLabel(value: string): string {
    if (/Previous|&laquo;|«/i.test(value)) return 'পূর্ববর্তী'
    if (/Next|&raquo;|»/i.test(value)) return 'পরবর্তী'
    return value.replace(/&hellip;/g, '…').replace(/<[^>]+>/g, '').trim()
}

type IconProps = {
    name: string
    className?: string
}

function Icon({ name, className = '' }: IconProps) {
    // Keep your existing icon paths / icon mapping here.

    return (
        <svg
            xmlns="http://www.w3.org/2000/svg"
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth={1.8}
            strokeLinecap="round"
            strokeLinejoin="round"
            className={`inline-block h-4.5 w-4.5 shrink-0 ${className}`}
            aria-hidden="true"
        >
            {/* Your existing SVG paths */}
        </svg>
    )
}



export default function Index({ comments, filters, statistics, newsPosts, moderators, permissions }: Props) {
    const { flash } = usePage<{ flash?: { success?: string; error?: string } }>().props
    const [form, setForm] = useState<FilterForm>(() => initialForm(filters))
    const [advancedOpen, setAdvancedOpen] = useState(() => Boolean(filters.news_post_id || filters.reviewed_by || filters.date_from || filters.date_to))
    const [selectedIds, setSelectedIds] = useState<number[]>([])
    const [confirmation, setConfirmation] = useState<Confirmation | null>(null)
    const [processing, setProcessing] = useState(false)
    const [error, setError] = useState<string | null>(null)
    const cancelRef = useRef<HTMLButtonElement>(null)
    const confirmRef = useRef<HTMLButtonElement>(null)
    const focusReturnRef = useRef<HTMLElement | null>(null)

    const currentPageIds = comments.data.map((comment) => comment.id)
    const selectedOnPage = currentPageIds.filter((id) => selectedIds.includes(id))
    const allSelected = currentPageIds.length > 0 && selectedOnPage.length === currentPageIds.length
    const someSelected = selectedOnPage.length > 0 && !allSelected
    const allCheckboxRef = useRef<HTMLInputElement>(null)
    const activeAdvancedCount = [filters.news_post_id, filters.reviewed_by, filters.date_from, filters.date_to].filter(Boolean).length
    const activeFilterCount = [filters.status !== 'pending', Boolean(filters.search), Boolean(filters.news_post_id), Boolean(filters.reviewed_by), Boolean(filters.date_from), Boolean(filters.date_to)].filter(Boolean).length

    useEffect(() => {
        setForm(initialForm(filters))
    }, [filters.status, filters.search, filters.news_post_id, filters.reviewed_by, filters.date_from, filters.date_to])
    useEffect(() => {
        setSelectedIds([])
        setConfirmation(null)
        setError(null)
    }, [comments.current_page, filters.status, filters.search, filters.news_post_id, filters.reviewed_by, filters.date_from, filters.date_to])
    useEffect(() => {
        if (allCheckboxRef.current) allCheckboxRef.current.indeterminate = someSelected
    }, [someSelected])
    useEffect(() => {
        if (!confirmation) return
        focusReturnRef.current = document.activeElement instanceof HTMLElement ? document.activeElement : null
        cancelRef.current?.focus()
        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape' && !processing) {
                setConfirmation(null)
                return
            }
            if (event.key !== 'Tab') return
            const first = cancelRef.current
            const last = confirmRef.current
            if (!first || !last) return
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault()
                last.focus()
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault()
                first.focus()
            }
        }
        document.addEventListener('keydown', onKeyDown)
        return () => {
            document.removeEventListener('keydown', onKeyDown)
            focusReturnRef.current?.focus()
        }
    }, [confirmation, processing])

    const update = <K extends keyof FilterForm>(key: K, value: FilterForm[K]) => setForm((prev) => ({ ...prev, [key]: value }))
    const navigate = (next: FilterForm) => {
        setError(null)
        router.get(route('admin.news-comments.index'), {
            status: next.status,
            search: next.search.trim(),
            ...(next.news_post_id ? { news_post_id: next.news_post_id } : {}),
            ...(next.reviewed_by ? { reviewed_by: next.reviewed_by } : {}),
            ...(next.date_from ? { date_from: next.date_from } : {}),
            ...(next.date_to ? { date_to: next.date_to } : {}),
        }, { preserveScroll: true, preserveState: true, replace: true })
    }
    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault()
        if (form.date_from && form.date_to && form.date_to < form.date_from) {
            setError('শেষ তারিখ শুরুর তারিখের আগে হতে পারবে না।')
            return
        }
        navigate(form)
    }
    const resetFilters = () => {
        const next: FilterForm = { status: 'pending', search: '', news_post_id: '', reviewed_by: '', date_from: '', date_to: '' }
        setForm(next)
        setAdvancedOpen(false)
        navigate(next)
    }
    const selectStatus = (status: FilterStatus) => {
        const next = { ...initialForm(filters), status }
        setForm(next)
        navigate(next)
    }
    const toggleSelection = (id: number) => setSelectedIds((ids) => ids.includes(id) ? ids.filter((item) => item !== id) : [...ids, id])
    const toggleAll = () => setSelectedIds(allSelected ? [] : [...currentPageIds])
    const submitModeration = () => {
        if (!confirmation || processing || !permissions.canModerate) return
        if (confirmation.kind === 'bulk' && (confirmation.ids.length === 0 || confirmation.ids.length > 100)) return
        setProcessing(true)
        setError(null)
        const url = confirmation.kind === 'single'
            ? route('admin.news-comments.update', confirmation.commentId)
            : route('admin.news-comments.bulk-update')
        const payload = confirmation.kind === 'single'
            ? { status: confirmation.action }
            : { status: confirmation.action, comment_ids: confirmation.ids }
        router.patch(url, payload, {
            preserveScroll: true,
            onSuccess: () => {
                setConfirmation(null)
                setSelectedIds([])
            },
            onError: (errors) => setError(errors.status || errors.comment_ids || Object.entries(errors).find(([key]) => key.startsWith('comment_ids.'))?.[1] || 'মন্তব্য মডারেশন করা যায়নি। আবার চেষ্টা করুন।'),
            onFinish: () => setProcessing(false),
        })
    }

    return (
        <AppLayout>
            <Head title="মন্তব্য মডারেশন" />
            <main className="mx-auto w-full max-w-7xl space-y-6 px-4 py-5 sm:px-6 sm:py-8">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <div className="mb-2 inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-100"><Icon name="layers" /> কনটেন্ট ম্যানেজমেন্ট</div>
                        <h1 className="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">মন্তব্য মডারেশন</h1>
                        <p className="mt-2 text-sm text-slate-500">পাঠকের মতামত পর্যালোচনা, অনুসন্ধান এবং পরিচালনা করুন।</p>
                    </div>
                    <div className="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-600 shadow-sm">সর্বমোট <strong className="text-slate-950">{statistics.total.toLocaleString('bn-BD')}</strong> মন্তব্য</div>
                </header>

                {flash?.success && <div role="status" className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{flash.success}</div>}
                {flash?.error && <div role="alert" className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{flash.error}</div>}
                {error && !confirmation && <div role="alert" className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{error}</div>}

                <section aria-label="মন্তব্যের অবস্থা" className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                    {filterKeys.map((key) => (
                        <button key={key} type="button" onClick={() => selectStatus(key)} aria-pressed={filters.status === key} className={`group relative overflow-hidden rounded-2xl border p-4 text-left shadow-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 sm:p-5 ${filters.status === key ? 'border-indigo-700 bg-indigo-700 text-white shadow-indigo-200' : 'border-slate-200 bg-white text-slate-900 hover:border-indigo-300 hover:shadow-md'}`}>
                            <span className={`text-xs font-semibold sm:text-sm ${filters.status === key ? 'text-indigo-100' : 'text-slate-500'}`}>{labels[key]}</span>
                            <span className="mt-3 block text-2xl font-bold tabular-nums sm:text-3xl">{(statistics[key === 'all' ? 'total' : key] ?? 0).toLocaleString('bn-BD')}</span>
                            <span className={`mt-3 block h-1 w-9 rounded-full ${key === 'pending' ? 'bg-amber-400' : key === 'approved' ? 'bg-emerald-400' : key === 'rejected' ? 'bg-rose-400' : key === 'hidden' ? 'bg-slate-400' : 'bg-indigo-300'}`} />
                        </button>
                    ))}
                </section>

                <section className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="filter-heading">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-white to-indigo-50/50 px-5 py-4 sm:px-6">
                        <div className="flex items-center gap-3">
                            <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700"><Icon name="filter" className="h-5 w-5" /></div>
                            <div>
                                <h2 id="filter-heading" className="text-base font-bold text-slate-900">স্মার্ট ফিল্টার</h2>
                                <p className="mt-0.5 text-xs text-slate-500">নির্দিষ্ট মন্তব্য দ্রুত খুঁজে নিন</p>
                            </div>
                        </div>
                        <div className="flex items-center gap-2">
                            {activeFilterCount > 0 && <span className="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700">{activeFilterCount.toLocaleString('bn-BD')} সক্রিয়</span>}
                            <button type="button" onClick={resetFilters} className="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"><Icon name="reset" /> রিসেট</button>
                        </div>
                    </div>
                    <form onSubmit={applyFilters} className="space-y-5 p-4 sm:p-6">
                        <div className="grid gap-4 lg:grid-cols-[minmax(0,1.7fr)_minmax(180px,0.7fr)]">
                            <div className="min-w-0">
                                <label htmlFor="comment-search" className="mb-2 block text-xs font-semibold text-slate-700">মন্তব্য অনুসন্ধান</label>
                                <div className="relative">
                                    <Icon name="search" className="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                                    <input id="comment-search" type="search" maxLength={150} value={form.search} onChange={(e) => update('search', e.target.value)} placeholder="নাম, ইমেইল, মন্তব্য বা সংবাদের শিরোনাম লিখুন..." className={`${inputClass} pl-11`} />
                                </div>
                            </div>
                            <div className="min-w-0">
                                <label htmlFor="comment-status" className="mb-2 block text-xs font-semibold text-slate-700">মন্তব্যের অবস্থা</label>
                                <select id="comment-status" value={form.status} onChange={(e) => update('status', e.target.value as FilterStatus)} className={inputClass}>
                                    {filterKeys.map((key) => <option key={key} value={key}>{labels[key]}</option>)}
                                </select>
                            </div>
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                            <button
                                type="button"
                                aria-expanded={advancedOpen}
                                aria-controls="advanced-comment-filters"
                                onClick={() => setAdvancedOpen((open) => !open)}
                                className="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
                            >
                                <Icon name="filter" className="h-4 w-4 shrink-0" />

                                <span>অ্যাডভান্সড ফিল্টার</span>

                                {activeAdvancedCount > 0 && (
                                    <span className="rounded-full bg-indigo-100 px-2 py-0.5 text-xs text-indigo-700">
                                        {activeAdvancedCount.toLocaleString('bn-BD')}
                                    </span>
                                )}

                                <Icon
                                    name="chevron"
                                    className={`h-4 w-4 shrink-0 transition-transform ${
                                        advancedOpen ? 'rotate-180' : ''
                                    }`}
                                />
                            </button>

                            <button
                                type="submit"
                                className="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-700 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-800"
                            >
                                <Icon name="search" className="h-4 w-4 shrink-0" />
                                <span>ফিল্টার প্রয়োগ করুন</span>
                            </button>
                        </div>
                        {advancedOpen && <div id="advanced-comment-filters" className="rounded-2xl border border-indigo-100 bg-slate-50/70 p-4 sm:p-5">
                            <div className="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800"><Icon name="layers" className="h-4 w-4 shrink-0 text-indigo-600" /> বিস্তারিত অনুসন্ধান</div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="min-w-0">
                                    <label htmlFor="news-post-filter" className="mb-2 block text-xs font-semibold text-slate-700">সংবাদ নির্বাচন</label>
                                    <select id="news-post-filter" value={form.news_post_id} onChange={(e) => update('news_post_id', e.target.value)} className={inputClass}>
                                        <option value="">সব সংবাদ</option>
                                        {form.news_post_id && !newsPosts.some((news) => String(news.id) === form.news_post_id) && <option value={form.news_post_id}>নির্বাচিত সংবাদ #{form.news_post_id}</option>}
                                        {newsPosts.map((news) => <option key={news.id} value={news.id}>{news.title}</option>)}
                                    </select>
                                </div>
                                <div className="min-w-0">
                                    <label htmlFor="moderator-filter" className="mb-2 block text-xs font-semibold text-slate-700">পর্যালোচনাকারী</label>
                                    <select id="moderator-filter" value={form.reviewed_by} onChange={(e) => update('reviewed_by', e.target.value)} className={inputClass}>
                                        <option value="">সব পর্যালোচনাকারী</option>
                                        {moderators.map((moderator) => <option key={moderator.id} value={moderator.id}>{moderator.name}</option>)}
                                    </select>
                                </div>
                                <div className="min-w-0">
                                    <label htmlFor="date-from" className="mb-2 block text-xs font-semibold text-slate-700">শুরুর তারিখ</label>
                                    <input id="date-from" type="date" value={form.date_from} max={form.date_to || undefined} onChange={(e) => update('date_from', e.target.value)} className={inputClass} />
                                </div>
                                <div className="min-w-0">
                                    <label htmlFor="date-to" className="mb-2 block text-xs font-semibold text-slate-700">শেষ তারিখ</label>
                                    <input id="date-to" type="date" value={form.date_to} min={form.date_from || undefined} onChange={(e) => update('date_to', e.target.value)} className={inputClass} />
                                </div>
                            </div>
                            <p className="mt-3 flex items-center gap-2 text-xs text-slate-500"><Icon name="calendar" className="h-4 w-4 shrink-0" /> তারিখগুলো মন্তব্য জমা দেওয়ার সময়ের ভিত্তিতে প্রযোজ্য।</p>
                        </div>}
                    </form>
                </section>

                <section aria-label="মন্তব্যের তালিকা" className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-6">
                        <div><h2 className="text-base font-bold text-slate-900">মন্তব্যের তালিকা</h2><p className="mt-1 text-xs text-slate-500">ফিল্টারে পাওয়া {comments.total.toLocaleString('bn-BD')} টি মন্তব্য</p></div>
                        {comments.from !== null && comments.to !== null && <span className="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-600">{comments.from.toLocaleString('bn-BD')}–{comments.to.toLocaleString('bn-BD')} প্রদর্শিত</span>}
                    </div>
                    {comments.data.length === 0 ? <div className="px-6 py-16 text-center"><div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><Icon name="search" className="h-7 w-7" /></div><h3 className="mt-4 font-semibold text-slate-800">কোনো মন্তব্য পাওয়া যায়নি</h3><p className="mt-1 text-sm text-slate-500">ফিল্টার পরিবর্তন করে আবার চেষ্টা করুন।</p><button type="button" onClick={resetFilters} className="mt-4 text-sm font-semibold text-indigo-700 hover:underline">ফিল্টার রিসেট করুন</button></div> : <>
                        {permissions.canModerate && <div className="flex flex-wrap items-center gap-3 border-b border-slate-200 bg-slate-50 px-4 py-3 sm:px-6">
                            <label className="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700"><input ref={allCheckboxRef} type="checkbox" checked={allSelected} onChange={toggleAll} disabled={processing} className="h-4 w-4 rounded border-slate-300 text-indigo-700 focus:ring-indigo-500" /> এই পৃষ্ঠার সব নির্বাচন</label>
                            <span className="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-slate-200">{selectedIds.length.toLocaleString('bn-BD')} নির্বাচিত</span>
                            <div className="flex flex-wrap gap-2 sm:ml-auto">{(['approved', 'rejected', 'hidden'] as Action[]).map((action) => <button key={action} type="button" disabled={processing || selectedIds.length === 0 || selectedIds.length > 100} onClick={() => { setError(null); setConfirmation({ kind: 'bulk', action, ids: [...selectedIds] }) }} className="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 disabled:cursor-not-allowed disabled:opacity-40">সব {actionLabels[action]}</button>)}</div>
                        </div>}
                        <div className="divide-y divide-slate-100">{comments.data.map((comment) => <article key={comment.id} className={`p-4 transition sm:p-6 ${selectedIds.includes(comment.id) ? 'bg-indigo-50/40' : 'hover:bg-slate-50/40'}`}>
                            <div className="flex items-start gap-3 sm:gap-4">
                                {permissions.canModerate && <input type="checkbox" aria-label={`${comment.guest_name}-এর মন্তব্য নির্বাচন`} checked={selectedIds.includes(comment.id)} onChange={() => toggleSelection(comment.id)} disabled={processing} className="mt-2 h-4 w-4 shrink-0 rounded border-slate-300 text-indigo-700 focus:ring-indigo-500" />}
                                <div className="min-w-0 flex-1 space-y-3">
                                    <div className="flex flex-wrap items-start justify-between gap-3"><div className="min-w-0"><h3 className="wrap-break-words text-sm font-bold text-slate-900 sm:text-base">{comment.guest_name}</h3><p className="mt-0.5 break-all text-xs text-slate-500">{comment.guest_email}</p></div><span className={`inline-flex shrink-0 rounded-full px-3 py-1 text-xs font-semibold ring-1 ${statusStyle[comment.status]}`}>{labels[comment.status]}</span></div>
                                    {comment.parent_id !== null && <p className="rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-700">উত্তর: {comment.parent_name ?? 'মূল মন্তব্য'}</p>}
                                    <p className="whitespace-pre-wrap wrap-break-words rounded-xl bg-slate-50 px-4 py-3 text-sm leading-7 text-slate-700 wrap-anywhere">{comment.body}</p>
                                    <div className="space-y-1.5 text-xs text-slate-500"><p className="wrap-break-words"><span className="font-semibold text-slate-700">সংবাদ:</span> {comment.news?.title ?? 'সংবাদ পাওয়া যায়নি'}</p><p>জমা: {formatDate(comment.created_at)}</p>{comment.reviewed_at && <p>পর্যালোচনা: {formatDate(comment.reviewed_at)}{comment.reviewer_name ? ` — ${comment.reviewer_name}` : ''}</p>}</div>
                                    <div className="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3"><Link href={route('admin.news-comments.show', comment.id)} className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-indigo-200 hover:text-indigo-700"><Icon name="external" /> বিস্তারিত দেখুন</Link>
                                        {permissions.canModerate && (['approved', 'rejected', 'hidden'] as Action[]).filter((action) => action !== comment.status).map((action) => <button key={action} type="button" disabled={processing} onClick={() => { setError(null); setConfirmation({ kind: 'single', action, commentId: comment.id, name: comment.guest_name }) }} className={`rounded-lg px-3.5 py-2 text-xs font-semibold text-white transition disabled:opacity-50 ${actionStyle[action]}`}>{actionLabels[action]}</button>)}
                                        <span className="ml-auto text-xs font-medium text-slate-400">#{comment.id.toLocaleString('bn-BD')}</span>
                                    </div>
                                </div>
                            </div>
                        </article>)}</div>
                    </>}
                    {comments.last_page > 1 && <nav aria-label="মন্তব্যের পৃষ্ঠা পরিবর্তন" className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-4 sm:px-6"><span className="text-xs text-slate-500">পৃষ্ঠা {comments.current_page.toLocaleString('bn-BD')} / {comments.last_page.toLocaleString('bn-BD')}</span><div className="flex flex-wrap gap-1.5">{comments.links.map((link, index) => link.url ? <Link key={index} href={link.url} preserveScroll aria-current={link.active ? 'page' : undefined} className={`rounded-lg border px-3 py-2 text-xs font-semibold transition ${link.active ? 'border-indigo-700 bg-indigo-700 text-white' : 'border-slate-200 text-slate-600 hover:bg-slate-50'}`}>{pageLabel(link.label)}</Link> : <span key={index} className="rounded-lg border border-slate-100 px-3 py-2 text-xs text-slate-400">{pageLabel(link.label)}</span>)}</div></nav>}
                </section>
            </main>
            {confirmation && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4"><div role="alertdialog" aria-modal="true" aria-labelledby="moderation-title" aria-describedby="moderation-description" className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><div className="mb-4 flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700"><Icon name="check" className="h-6 w-6" /></div><h2 id="moderation-title" className="text-lg font-bold text-slate-950">মডারেশন নিশ্চিত করুন</h2><p id="moderation-description" className="mt-2 text-sm leading-7 text-slate-600">{confirmation.kind === 'bulk' ? `নির্বাচিত ${confirmation.ids.length.toLocaleString('bn-BD')} টি মন্তব্য` : `${confirmation.name}-এর মন্তব্যটি`} <strong>{actionLabels[confirmation.action]}</strong> করতে চান?</p>{error && <p role="alert" className="mt-3 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{error}</p>}<div className="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"><button ref={cancelRef} type="button" disabled={processing} onClick={() => { setConfirmation(null); setError(null) }} className="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50">বাতিল</button><button ref={confirmRef} type="button" disabled={processing} onClick={submitModeration} className={`rounded-xl px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-50 ${actionStyle[confirmation.action]}`}>{processing ? 'প্রক্রিয়াধীন...' : 'নিশ্চিত করুন'}</button></div></div></div>}
        </AppLayout>
    )
}
