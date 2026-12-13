
import { Head, Link, router } from '@inertiajs/react'
import { useState } from 'react'

import AppLayout from '@/layouts/app-layout'

declare function route(
    name: string,
    params?: string | number | Record<string, unknown>,
): string

type Status = 'pending' | 'approved' | 'rejected' | 'hidden'
type Action = Exclude<Status, 'pending'>

type ThreadComment = {
    id: number
    guest_name: string
    body: string
    status: Status
    created_at: string | null
    reviewed_at?: string | null
    reviewer_name?: string | null
}

type CommentDetail = ThreadComment & {
    guest_email: string
    reviewed_at: string | null
    reviewer_name: string | null
    news: {
        id: number
        title: string
        slug: string
        status: string
        scheduled_at: string | null
    } | null
    parent: ThreadComment | null
    replies: ThreadComment[]
}

type ModerationAudit = {
    id: number
    previous_status: Status
    new_status: Status
    source: 'individual' | 'bulk' | 'cascade'
    moderator: { id: number; name: string } | null
    created_at: string | null
}

type AuditHistory = {
    data: ModerationAudit[]
    current_page: number
    last_page: number
    total: number
    prev_page_url: string | null
    next_page_url: string | null
}

type Props = {
    comment: CommentDetail
    auditHistory?: AuditHistory
    permissions: {
        canModerate: boolean
    }
}

const statusLabels: Record<Status, string> = {
    pending: 'অপেক্ষমাণ',
    approved: 'অনুমোদিত',
    rejected: 'প্রত্যাখ্যাত',
    hidden: 'লুকানো',
}

const statusStyles: Record<Status, string> = {
    pending: 'bg-amber-100 text-amber-800',
    approved: 'bg-green-100 text-green-800',
    rejected: 'bg-red-100 text-red-800',
    hidden: 'bg-gray-100 text-gray-700',
}

const actionLabels: Record<Action, string> = {
    approved: 'অনুমোদন',
    rejected: 'প্রত্যাখ্যান',
    hidden: 'লুকানো',
}

const sourceLabels: Record<ModerationAudit['source'], string> = {
    individual: 'একক মডারেশন',
    bulk: 'একসঙ্গে মডারেশন',
    cascade: 'মূল মন্তব্যের কারণে স্বয়ংক্রিয় পরিবর্তন',
}

function formatDate(value: string | null | undefined): string {
    if (!value) return '—'

    const date = new Date(value)

    if (Number.isNaN(date.getTime())) return '—'

    return new Intl.DateTimeFormat('bn-BD', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date)
}

function ThreadCard({
    comment,
    title,
}: {
    comment: ThreadComment
    title: string
}) {
    return (
        <article className="rounded-xl border border-gray-200 bg-white p-4 sm:p-5">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p className="text-xs font-medium text-gray-500">
                        {title}
                    </p>
                    <h3 className="mt-1 font-semibold text-gray-950">
                        {comment.guest_name}
                    </h3>
                </div>

                <span
                    className={`rounded-full px-3 py-1 text-xs font-semibold ${statusStyles[comment.status]}`}
                >
                    {statusLabels[comment.status]}
                </span>
            </div>

            <p className="mt-4 whitespace-pre-wrap wrap-break-words text-sm leading-7 text-gray-700 [overflow-wrap:anywhere]">
                {comment.body}
            </p>

            <p className="mt-4 text-xs text-gray-500">
                জমা: {formatDate(comment.created_at)}
            </p>

            {comment.reviewed_at && (
                <p className="mt-1 text-xs text-gray-500">
                    পর্যালোচনা: {formatDate(comment.reviewed_at)}
                    {comment.reviewer_name
                        ? ` — ${comment.reviewer_name}`
                        : ''}
                </p>
            )}
        </article>
    )
}

export default function Show({
    comment,
    auditHistory,
    permissions,
}: Props) {
    const [processing, setProcessing] = useState(false)
    const [error, setError] = useState<string | null>(null)

    const moderate = (action: Action) => {
        if (processing || !permissions.canModerate) return

        const confirmed = window.confirm(
            `আপনি কি মন্তব্যটি ${actionLabels[action]} করতে চান?`,
        )

        if (!confirmed) return

        setProcessing(true)
        setError(null)

        router.patch(
            route('admin.news-comments.update', comment.id),
            { status: action },
            {
                preserveScroll: true,
                onError: (errors) => {
                    setError(
                        errors.status ||
                            'মন্তব্য মডারেশন করা যায়নি।',
                    )
                },
                onFinish: () => setProcessing(false),
            },
        )
    }

    return (
        <AppLayout>
            <Head title="মন্তব্যের বিস্তারিত" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 sm:p-6">
                <div>
                    <Link
                        href={route('admin.news-comments.index')}
                        className="text-sm font-semibold text-red-700 hover:underline"
                    >
                        ← মন্তব্যের তালিকায় ফিরুন
                    </Link>

                    <h1 className="mt-4 text-2xl font-bold text-gray-950">
                        মন্তব্যের বিস্তারিত
                    </h1>

                    <p className="mt-1 text-sm text-gray-500">
                        মন্তব্য #{comment.id.toLocaleString('bn-BD')}
                    </p>
                </div>

                {error && (
                    <div
                        role="alert"
                        className="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"
                    >
                        {error}
                    </div>
                )}

                <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-lg font-semibold text-gray-950">
                                {comment.guest_name}
                            </h2>
                            <p className="break-all text-sm text-gray-500">
                                {comment.guest_email}
                            </p>
                        </div>

                        <span
                            className={`rounded-full px-3 py-1 text-xs font-semibold ${statusStyles[comment.status]}`}
                        >
                            {statusLabels[comment.status]}
                        </span>
                    </div>

                    <div className="mt-5 rounded-lg bg-gray-50 p-4">
                        <p className="whitespace-pre-wrap wrap-break-words text-sm leading-8 text-gray-800 [overflow-wrap:anywhere]">
                            {comment.body}
                        </p>
                    </div>

                    <div className="mt-5 space-y-2 text-sm text-gray-600">
                        <p>জমা: {formatDate(comment.created_at)}</p>
                        <p>
                            পর্যালোচনা: {formatDate(comment.reviewed_at)}
                        </p>
                        <p>
                            পর্যালোচনাকারী:{' '}
                            {comment.reviewer_name ?? '—'}
                        </p>
                    </div>

                    {permissions.canModerate && (
                        <div className="mt-6 flex flex-wrap gap-2 border-t border-gray-100 pt-5">
                            {(
                                ['approved', 'rejected', 'hidden'] as Action[]
                            )
                                .filter(
                                    (action) => action !== comment.status,
                                )
                                .map((action) => (
                                    <button
                                        key={action}
                                        type="button"
                                        disabled={processing}
                                        onClick={() => moderate(action)}
                                        className="rounded-lg bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-gray-800 disabled:opacity-50"
                                    >
                                        {actionLabels[action]}
                                    </button>
                                ))}
                        </div>
                    )}
                </section>

                <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 className="text-lg font-semibold text-gray-950">
                        সংবাদ প্রসঙ্গ
                    </h2>

                    {comment.news ? (
                        <div className="mt-4 space-y-3 text-sm text-gray-700">
                            <p className="font-semibold">
                                <a
                                    href={route('news.show', comment.news.slug)}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="text-blue-700 hover:text-blue-900 hover:underline"
                                >
                                    {comment.news.title}
                                </a>
                            </p>

                            <p>
                                প্রকাশনার অবস্থা:{' '}
                                {comment.news.status}
                            </p>

                            <p>
                                নির্ধারিত সময়:{' '}
                                {formatDate(comment.news.scheduled_at)}
                            </p>

                            <p className="text-xs text-gray-500">
                                Slug: {comment.news.slug}
                            </p>
                        </div>
                    ) : (
                        <p className="mt-3 text-sm text-gray-500">
                            সংশ্লিষ্ট সংবাদ পাওয়া যায়নি।
                        </p>
                    )}
                </section>

                <section className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="audit-history-heading">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="audit-history-heading" className="text-lg font-semibold text-gray-950">
                            মডারেশন ইতিহাস
                        </h2>
                        {auditHistory && (
                            <span className="text-xs text-gray-500">
                                মোট {auditHistory.total.toLocaleString('bn-BD')}টি পরিবর্তন
                            </span>
                        )}
                    </div>

                    {!auditHistory || auditHistory.data.length === 0 ? (
                        <p className="mt-4 text-sm text-gray-500">
                            কোনো মডারেশন ইতিহাস পাওয়া যায়নি।
                        </p>
                    ) : (
                        <>
                            <ol className="mt-5 space-y-5 border-l-2 border-gray-200 pl-4 sm:pl-6">
                                {auditHistory.data.map((audit) => (
                                    <li key={audit.id} className="relative min-w-0">
                                        <span aria-hidden="true" className="absolute -left-[23px] top-1.5 h-3 w-3 rounded-full border-2 border-white bg-gray-700 sm:-left-[31px]" />
                                        <div className="flex flex-wrap items-center gap-2 text-sm">
                                            <span className={`rounded-full px-2 py-1 text-xs font-semibold ${statusStyles[audit.previous_status]}`}>
                                                {statusLabels[audit.previous_status]}
                                            </span>
                                            <span aria-label="থেকে">→</span>
                                            <span className={`rounded-full px-2 py-1 text-xs font-semibold ${statusStyles[audit.new_status]}`}>
                                                {statusLabels[audit.new_status]}
                                            </span>
                                        </div>
                                        <p className="mt-2 break-words text-sm font-medium text-gray-800">
                                            {audit.moderator?.name ?? 'অজানা পর্যালোচনাকারী'}
                                        </p>
                                        <p className="mt-1 text-xs text-gray-500">
                                            {sourceLabels[audit.source] ?? audit.source} · {formatDate(audit.created_at)}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                            {auditHistory.last_page > 1 && (
                                <nav aria-label="মডারেশন ইতিহাসের পৃষ্ঠা" className="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">
                                    <span className="text-xs text-gray-500">
                                        পৃষ্ঠা {auditHistory.current_page.toLocaleString('bn-BD')} / {auditHistory.last_page.toLocaleString('bn-BD')}
                                    </span>
                                    <div className="flex flex-wrap gap-2">
                                        {auditHistory.prev_page_url ? (
                                            <Link href={auditHistory.prev_page_url} preserveScroll preserveState className="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                                পূর্ববর্তী
                                            </Link>
                                        ) : (
                                            <span className="rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-400">পূর্ববর্তী</span>
                                        )}
                                        {auditHistory.next_page_url ? (
                                            <Link href={auditHistory.next_page_url} preserveScroll preserveState className="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                                পরবর্তী
                                            </Link>
                                        ) : (
                                            <span className="rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-400">পরবর্তী</span>
                                        )}
                                    </div>
                                </nav>
                            )}
                        </>
                    )}
                </section>

                {comment.parent && (
                    <section className="space-y-3">
                        <h2 className="text-lg font-semibold text-gray-950">
                            মূল মন্তব্য
                        </h2>

                        <ThreadCard
                            comment={comment.parent}
                            title="যে মন্তব্যের উত্তর দেওয়া হয়েছে"
                        />
                    </section>
                )}

                {comment.replies.length > 0 && (
                    <section className="space-y-3">
                        <h2 className="text-lg font-semibold text-gray-950">
                            উত্তরসমূহ (
                            {comment.replies.length.toLocaleString('bn-BD')}
                            )
                        </h2>

                        {comment.replies.map((reply) => (
                            <ThreadCard
                                key={reply.id}
                                comment={reply}
                                title="পাঠকের উত্তর"
                            />
                        ))}
                    </section>
                )}
            </div>
        </AppLayout>
    )
}
