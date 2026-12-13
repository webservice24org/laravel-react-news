
import { Head, Link, router } from '@inertiajs/react'
import {
    Activity,
    ArrowLeft,
    CheckCircle2,
    Clock3,
    EyeOff,
    MessageSquareText,
    ShieldCheck,
    TrendingUp,
    Users,
    XCircle,
} from 'lucide-react'
import { useMemo } from 'react'
import {
    Area,
    AreaChart,
    CartesianGrid,
    Legend,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts'

import AppLayout from '@/layouts/app-layout'

import AnalyticsFilters, {
    type AnalyticsFilterOptions,
    type AnalyticsFilterValues,
} from '@/components/Admin/NewsComments/AnalyticsFilters'

import {
    AnalyticsComparisonSection,
    ArticleRankingsSection,
    type AnalyticsComparison,
    type ArticleRanking,
} from '@/components/Admin/NewsComments/AnalyticsReportSections'
import AnalyticsExport from '@/components/Admin/NewsComments/AnalyticsExport'
import { analyticsQuery } from '@/components/Admin/NewsComments/analyticsQuery'
declare function route(
    name: string,
    params?: string | number | Record<string, unknown>,
): string

type PeriodDays = 7 | 30 | 90

type TrendPoint = {
    date: string
    count: number
}

type ModeratorActivity = {
    moderator_id: number
    moderator_name: string
    total_actions: number
}

type Analytics = {
    period: {
        days: number
        from: string
        to: string
    }
    statistics: {
        total: number
        pending: number
        approved: number
        rejected: number
        hidden: number
    }
    submission_trend: TrendPoint[]
    moderation_trend: TrendPoint[]
    moderator_activity: ModeratorActivity[]
    pending_queue: {
        older_than_24_hours: number
        oldest_created_at: string | null
    }
     comparison: AnalyticsComparison | null
    article_rankings: ArticleRanking[]
}

type Props = {
    analytics: Analytics
    filters: AnalyticsFilterValues
    filterOptions: AnalyticsFilterOptions
}

type ChartPoint = {
    date: string
    label: string
    submissions: number
    moderations: number
}

const numberFormatter = new Intl.NumberFormat('bn-BD')

function formatNumber(value: number): string {
    return numberFormatter.format(value)
}

function formatDate(value: string | null): string {
    if (!value) return '—'

    const date = new Date(value)

    if (Number.isNaN(date.getTime())) return '—'

    return new Intl.DateTimeFormat('bn-BD', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date)
}

function formatChartDate(date: string): string {
    const parsed = new Date(`${date}T00:00:00`)

    if (Number.isNaN(parsed.getTime())) return date

    return new Intl.DateTimeFormat('bn-BD', {
        day: 'numeric',
        month: 'short',
    }).format(parsed)
}

function StatCard({
    title,
    value,
    description,
    icon: Icon,
    iconClass,
}: {
    title: string
    value: number
    description: string
    icon: typeof Activity
    iconClass: string
}) {
    return (
        <article className="min-w-0 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-sm font-medium text-gray-500">
                        {title}
                    </p>
                    <p className="mt-3 text-2xl font-bold tracking-tight text-gray-950 sm:text-3xl">
                        {formatNumber(value)}
                    </p>
                </div>

                <span
                    className={`flex size-11 shrink-0 items-center justify-center rounded-xl ${iconClass}`}
                >
                    <Icon className="size-5" aria-hidden="true" />
                </span>
            </div>

            <p className="mt-4 text-xs leading-5 text-gray-500">
                {description}
            </p>
        </article>
    )
}

function EmptyChart() {
    return (
        <div className="flex h-72 flex-col items-center justify-center gap-3 text-center">
            <TrendingUp className="size-9 text-gray-300" />
            <p className="text-sm text-gray-500">
                নির্বাচিত সময়ে কোনো তথ্য পাওয়া যায়নি।
            </p>
        </div>
    )
}

function TrendChart({
    title,
    description,
    data,
    dataKey,
    color,
}: {
    title: string
    description: string
    data: ChartPoint[]
    dataKey: 'submissions' | 'moderations'
    color: string
}) {
    const hasActivity = data.some((item) => item[dataKey] > 0)

    return (
        <section className="min-w-0 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <div>
                <h2 className="text-base font-semibold text-gray-950 sm:text-lg">
                    {title}
                </h2>
                <p className="mt-1 text-xs leading-5 text-gray-500">
                    {description}
                </p>
            </div>

            {!hasActivity ? (
                <EmptyChart />
            ) : (
                <div className="mt-6 h-72 w-full min-w-0 sm:h-80">
                    <ResponsiveContainer width="100%" height="100%">
                        <AreaChart
                            data={data}
                            margin={{
                                top: 10,
                                right: 8,
                                left: -22,
                                bottom: 0,
                            }}
                        >
                            <CartesianGrid
                                strokeDasharray="3 3"
                                stroke="#e5e7eb"
                                vertical={false}
                            />

                            <XAxis
                                dataKey="label"
                                tick={{ fontSize: 11 }}
                                tickLine={false}
                                axisLine={false}
                                minTickGap={32}
                            />

                            <YAxis
                                allowDecimals={false}
                                tick={{ fontSize: 11 }}
                                tickLine={false}
                                axisLine={false}
                            />

                            <Tooltip
                                formatter={(value) =>
                                    formatNumber(Number(value ?? 0))
                                }
                                labelFormatter={(_, payload) => {
                                    const point = payload?.[0]?.payload as
                                        | ChartPoint
                                        | undefined

                                    return point?.date ?? ''
                                }}
                            />

                            <Area
                                type="monotone"
                                dataKey={dataKey}
                                name={
                                    dataKey === 'submissions'
                                        ? 'নতুন মন্তব্য'
                                        : 'মডারেশন কার্যক্রম'
                                }
                                stroke={color}
                                fill={color}
                                fillOpacity={0.12}
                                strokeWidth={2.5}
                                dot={false}
                                activeDot={{ r: 5 }}
                            />
                        </AreaChart>
                    </ResponsiveContainer>
                </div>
            )}
        </section>
    )
}

export default function AnalyticsPage({
    analytics,
    filters,
    filterOptions,
}: Props) {
    const chartData = useMemo<ChartPoint[]>(() => {
        const moderationByDate = new Map(
            analytics.moderation_trend.map((item) => [
                item.date,
                item.count,
            ]),
        )

        return analytics.submission_trend.map((item) => ({
            date: item.date,
            label: formatChartDate(item.date),
            submissions: item.count,
            moderations: moderationByDate.get(item.date) ?? 0,
        }))
    }, [analytics.submission_trend, analytics.moderation_trend])

    const totalSubmissions = chartData.reduce(
        (total, item) => total + item.submissions,
        0,
    )

    const totalModerations = chartData.reduce(
        (total, item) => total + item.moderations,
        0,
    )

    const changePeriod = (days: PeriodDays) => {
        if (filters.period === `${days}d`) return

        router.get(
            route('admin.news-comments.analytics'),
            analyticsQuery({ ...filters, period: `${days}d`, days }),
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        )
    }

    const statistics = [
        {
            title: 'মোট মন্তব্য',
            value: analytics.statistics.total,
            description: 'সর্বমোট জমা হওয়া মন্তব্য',
            icon: MessageSquareText,
            iconClass: 'bg-blue-50 text-blue-700',
        },
        {
            title: 'অপেক্ষমাণ',
            value: analytics.statistics.pending,
            description: 'মডারেশনের অপেক্ষায় রয়েছে',
            icon: Clock3,
            iconClass: 'bg-amber-50 text-amber-700',
        },
        {
            title: 'অনুমোদিত',
            value: analytics.statistics.approved,
            description: 'অনুমোদিত মন্তব্যের সংখ্যা',
            icon: CheckCircle2,
            iconClass: 'bg-green-50 text-green-700',
        },
        {
            title: 'প্রত্যাখ্যাত',
            value: analytics.statistics.rejected,
            description: 'প্রত্যাখ্যাত মন্তব্যের সংখ্যা',
            icon: XCircle,
            iconClass: 'bg-red-50 text-red-700',
        },
        {
            title: 'লুকানো',
            value: analytics.statistics.hidden,
            description: 'বর্তমানে লুকানো মন্তব্য',
            icon: EyeOff,
            iconClass: 'bg-gray-100 text-gray-700',
        },
    ]

    return (
        <AppLayout>
            <Head title="মন্তব্য অ্যানালিটিক্স" />

            <main className="mx-auto w-full max-w-7xl min-w-0 space-y-6 p-4 sm:p-6">
                <header className="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                    <div className="min-w-0">
                        <Link
                            href={route('admin.news-comments.index')}
                            className="inline-flex items-center gap-2 text-sm font-medium text-red-700 hover:underline"
                        >
                            <ArrowLeft className="size-4" />
                            মন্তব্য ব্যবস্থাপনায় ফিরুন
                        </Link>

                        <h1 className="mt-4 text-2xl font-bold tracking-tight text-gray-950 sm:text-3xl">
                            মন্তব্য অ্যানালিটিক্স
                        </h1>

                        <p className="mt-2 text-sm leading-6 text-gray-500">
                            মন্তব্যের পরিসংখ্যান, মডারেশন কার্যক্রম
                            এবং পর্যালোচনাকারীদের তথ্য।
                        </p>
                    </div>

                    <div
                        className="inline-flex w-fit max-w-full flex-wrap gap-1 rounded-xl border border-gray-200 bg-white p-1"
                        aria-label="রিপোর্টের সময়সীমা"
                    >
                        {([7, 30, 90] as const).map((days) => (
                            <button
                                key={days}
                                type="button"
                                onClick={() => changePeriod(days)}
                                aria-pressed={filters.period === `${days}d`}
                                className={`rounded-lg px-3 py-2 text-sm font-semibold transition ${
                                    filters.period === `${days}d`
                                        ? 'bg-gray-900 text-white'
                                        : 'text-gray-600 hover:bg-gray-100'
                                }`}
                            >
                                {formatNumber(days)} দিন
                            </button>
                        ))}
                    </div>
                </header>

                <AnalyticsFilters
                    filters={filters}
                    options={filterOptions}
                    analyticsUrl={route('admin.news-comments.analytics')}
                />
                <AnalyticsExport
                    filters={filters}
                    exportUrl={route('admin.news-comments.analytics.export')}
                />

                <section
                    className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5"
                    aria-label="মন্তব্যের সার্বিক পরিসংখ্যান"
                >
                    {statistics.map((stat) => (
                        <StatCard key={stat.title} {...stat} />
                    ))}
                </section>

                <section className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <article className="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                        <div className="flex items-center justify-between gap-3">
                            <div>
                                <p className="text-sm text-gray-500">
                                    নতুন মন্তব্য
                                </p>
                                <p className="mt-2 text-3xl font-bold text-gray-950">
                                    {formatNumber(totalSubmissions)}
                                </p>
                            </div>
                            <MessageSquareText className="size-8 text-blue-600" />
                        </div>

                        <p className="mt-3 text-xs text-gray-500">
                            নির্বাচিত {formatNumber(filters.days)} দিনে জমা
                            হয়েছে
                        </p>
                    </article>

                    <article className="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                        <div className="flex items-center justify-between gap-3">
                            <div>
                                <p className="text-sm text-gray-500">
                                    মডারেশন কার্যক্রম
                                </p>
                                <p className="mt-2 text-3xl font-bold text-gray-950">
                                    {formatNumber(totalModerations)}
                                </p>
                            </div>
                            <Activity className="size-8 text-emerald-600" />
                        </div>

                        <p className="mt-3 text-xs text-gray-500">
                            নির্বাচিত সময়ে মোট স্ট্যাটাস পরিবর্তন
                        </p>
                    </article>
                </section>

                <AnalyticsComparisonSection
                    comparison={analytics.comparison}
                />

                <section className="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-2">
                    <TrendChart
                        title="মন্তব্য জমার প্রবণতা"
                        description="প্রতিদিন নতুন জমা হওয়া মন্তব্যের সংখ্যা"
                        data={chartData}
                        dataKey="submissions"
                        color="#2563eb"
                    />

                    <TrendChart
                        title="মডারেশন কার্যক্রমের প্রবণতা"
                        description="প্রতিদিন রেকর্ড হওয়া মডারেশন অ্যাকশন"
                        data={chartData}
                        dataKey="moderations"
                        color="#059669"
                    />
                </section>

                <section className="grid grid-cols-1 gap-4 xl:grid-cols-3">
                    <article className="min-w-0 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm xl:col-span-2">
                        <div className="flex items-center gap-3">
                            <Users className="size-5 text-gray-600" />
                            <h2 className="text-lg font-semibold text-gray-950">
                                মডারেটর কার্যক্রম
                            </h2>
                        </div>

                        <p className="mt-1 text-xs text-gray-500">
                            নির্বাচিত সময়ে সর্বাধিক মডারেশন অ্যাকশন
                            সম্পন্ন করা ১০ জন।
                        </p>

                        {analytics.moderator_activity.length === 0 ? (
                            <p className="mt-8 text-center text-sm text-gray-500">
                                এই সময়ে কোনো মডারেটর কার্যক্রম পাওয়া যায়নি।
                            </p>
                        ) : (
                            <div className="mt-6 space-y-5">
                                {analytics.moderator_activity.map(
                                    (moderator, index) => {
                                        const max =
                                            analytics.moderator_activity[0]
                                                ?.total_actions ?? 1

                                        const percentage =
                                            max > 0
                                                ? (moderator.total_actions /
                                                      max) *
                                                  100
                                                : 0

                                        return (
                                            <div
                                                key={moderator.moderator_id}
                                                className="min-w-0"
                                            >
                                                <div className="mb-2 flex items-center justify-between gap-3 text-sm">
                                                    <p className="min-w-0 truncate font-medium text-gray-800">
                                                        <span className="mr-2 text-gray-400">
                                                            {formatNumber(
                                                                index + 1,
                                                            )}
                                                            .
                                                        </span>
                                                        {
                                                            moderator.moderator_name
                                                        }
                                                    </p>

                                                    <span className="shrink-0 font-semibold text-gray-950">
                                                        {formatNumber(
                                                            moderator.total_actions,
                                                        )}
                                                    </span>
                                                </div>

                                                <div className="h-2 overflow-hidden rounded-full bg-gray-100">
                                                    <div
                                                        className="h-full rounded-full bg-blue-600"
                                                        style={{
                                                            width: `${percentage}%`,
                                                        }}
                                                    />
                                                </div>
                                            </div>
                                        )
                                    },
                                )}
                            </div>
                        )}
                    </article>

                    <article className="min-w-0 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                        <div className="flex items-center gap-3">
                            <ShieldCheck className="size-5 text-amber-700" />
                            <h2 className="text-lg font-semibold text-gray-950">
                                অপেক্ষমাণ মন্তব্য
                            </h2>
                        </div>

                        <p className="mt-6 text-sm text-gray-500">
                            ২৪ ঘণ্টার বেশি অপেক্ষমাণ
                        </p>

                        <p className="mt-2 text-4xl font-bold text-amber-700">
                            {formatNumber(
                                analytics.pending_queue
                                    .older_than_24_hours,
                            )}
                        </p>

                        <div className="mt-6 border-t border-gray-100 pt-5">
                            <p className="text-sm text-gray-500">
                                সবচেয়ে পুরোনো অপেক্ষমাণ মন্তব্য
                            </p>

                            <p className="mt-2 text-sm font-semibold text-gray-800">
                                {formatDate(
                                    analytics.pending_queue.oldest_created_at,
                                )}
                            </p>
                        </div>

                        <Link
                            href={route('admin.news-comments.index', {
                                status: 'pending',
                            })}
                            className="mt-6 inline-flex items-center gap-2 rounded-lg bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-gray-800"
                        >
                            অপেক্ষমাণ মন্তব্য দেখুন
                            <ArrowLeft className="size-4 rotate-180" />
                        </Link>
                    </article>
                </section>

                <ArticleRankingsSection
                    articles={analytics.article_rankings}
                />

                

                <footer className="text-xs leading-5 text-gray-500">
                    সার্বিক স্ট্যাটাসের পরিসংখ্যান সব মন্তব্যের জন্য।
                    প্রবণতা ও মডারেটর কার্যক্রম নির্বাচিত সময়সীমার
                    জন্য গণনা করা হয়েছে। একই মন্তব্য একাধিকবার
                    মডারেট হলে প্রতিটি স্ট্যাটাস পরিবর্তন আলাদা
                    অ্যাকশন হিসেবে গণনা হবে।
                </footer>
            </main>
        </AppLayout>
    )
}
