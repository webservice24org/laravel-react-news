
import { router } from '@inertiajs/react'
import { RotateCcw, Search } from 'lucide-react'
import { useEffect, useState } from 'react'

import { analyticsQuery } from './analyticsQuery'

type Period = '7d' | '30d' | '90d' | 'custom'

export type AnalyticsFilterValues = {
    period: Period
    days: number
    date_from: string
    date_to: string
    moderator_id: number | null
    news_post_id: number | null
    compare: boolean
}

export type AnalyticsFilterOptions = {
    moderators: {
        id: number
        name: string
    }[]
    articles: {
        id: number
        title: string
    }[]
}

type Props = {
    filters: AnalyticsFilterValues
    options: AnalyticsFilterOptions
    analyticsUrl: string
}

export default function AnalyticsFilters({
    filters,
    options,
    analyticsUrl,
}: Props) {
    const [form, setForm] = useState(filters)
    const [loading, setLoading] = useState(false)

    useEffect(() => {
        setForm(filters)
    }, [filters])

    const update = <K extends keyof AnalyticsFilterValues>(
        key: K,
        value: AnalyticsFilterValues[K],
    ) => {
        setForm((current) => ({
            ...current,
            [key]: value,
        }))
    }

    const applyFilters = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault()

        if (
            form.period === 'custom' &&
            (!form.date_from || !form.date_to || form.date_from > form.date_to)
        ) {
            return
        }

        router.get(analyticsUrl, analyticsQuery(form), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        })
    }

    const resetFilters = () => {
        router.get(
            analyticsUrl,
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        )
    }

    const inputClass =
        'w-full min-w-0 rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100'

    return (
        <section className="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <div className="mb-5">
                <h2 className="text-lg font-semibold text-gray-950">
                    অ্যাডভান্সড রিপোর্ট ফিল্টার
                </h2>
                <p className="mt-1 text-sm text-gray-500">
                    সময়সীমা, মডারেটর ও সংবাদ নির্বাচন করে
                    প্রতিবেদন দেখুন।
                </p>
            </div>

            <form onSubmit={applyFilters} className="space-y-5">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <label className="block space-y-2">
                        <span className="text-sm font-medium text-gray-700">
                            সময়সীমা
                        </span>
                        <select
                            value={form.period}
                            onChange={(event) =>
                                update(
                                    'period',
                                    event.target.value as Period,
                                )
                            }
                            className={inputClass}
                        >
                            <option value="7d">সর্বশেষ ৭ দিন</option>
                            <option value="30d">সর্বশেষ ৩০ দিন</option>
                            <option value="90d">সর্বশেষ ৯০ দিন</option>
                            <option value="custom">কাস্টম সময়সীমা</option>
                        </select>
                    </label>

                    <label className="block space-y-2">
                        <span className="text-sm font-medium text-gray-700">
                            মডারেটর
                        </span>
                        <select
                            value={form.moderator_id ?? ''}
                            onChange={(event) =>
                                update(
                                    'moderator_id',
                                    event.target.value
                                        ? Number(event.target.value)
                                        : null,
                                )
                            }
                            className={inputClass}
                        >
                            <option value="">সব মডারেটর</option>
                            {options.moderators.map((moderator) => (
                                <option
                                    key={moderator.id}
                                    value={moderator.id}
                                >
                                    {moderator.name}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="block space-y-2">
                        <span className="text-sm font-medium text-gray-700">
                            সংবাদ
                        </span>
                        <select
                            value={form.news_post_id ?? ''}
                            onChange={(event) =>
                                update(
                                    'news_post_id',
                                    event.target.value
                                        ? Number(event.target.value)
                                        : null,
                                )
                            }
                            className={inputClass}
                        >
                            <option value="">সব সংবাদ</option>
                            {options.articles.map((article) => (
                                <option
                                    key={article.id}
                                    value={article.id}
                                >
                                    {article.title}
                                </option>
                            ))}
                        </select>
                    </label>

                    <div className="flex items-end">
                        <label className="flex min-h-11 cursor-pointer items-center gap-3">
                            <input
                                type="checkbox"
                                checked={form.compare}
                                onChange={(event) =>
                                    update(
                                        'compare',
                                        event.target.checked,
                                    )
                                }
                                className="size-4 rounded border-gray-300 text-blue-600"
                            />
                            <span className="text-sm font-medium text-gray-700">
                                আগের সময়ের সঙ্গে তুলনা
                            </span>
                        </label>
                    </div>
                </div>

                {form.period === 'custom' && (
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <label className="block space-y-2">
                            <span className="text-sm font-medium text-gray-700">
                                শুরুর তারিখ
                            </span>
                            <input
                                type="date"
                                required
                                value={form.date_from}
                                onChange={(event) =>
                                    update(
                                        'date_from',
                                        event.target.value,
                                    )
                                }
                                className={inputClass}
                            />
                        </label>

                        <label className="block space-y-2">
                            <span className="text-sm font-medium text-gray-700">
                                শেষের তারিখ
                            </span>
                            <input
                                type="date"
                                required
                                min={form.date_from || undefined}
                                value={form.date_to}
                                onChange={(event) =>
                                    update(
                                        'date_to',
                                        event.target.value,
                                    )
                                }
                                className={inputClass}
                            />
                        </label>
                    </div>
                )}

                <div className="flex flex-wrap gap-3 border-t border-gray-100 pt-5">
                    <button
                        type="submit"
                        disabled={loading}
                        className="inline-flex items-center gap-2 rounded-lg bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-gray-800 disabled:opacity-50"
                    >
                        <Search className="size-4" />
                        {loading ? 'লোড হচ্ছে...' : 'রিপোর্ট দেখুন'}
                    </button>

                    <button
                        type="button"
                        onClick={resetFilters}
                        disabled={loading}
                        className="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        <RotateCcw className="size-4" />
                        ফিল্টার রিসেট
                    </button>
                </div>
            </form>
        </section>
    )
}
