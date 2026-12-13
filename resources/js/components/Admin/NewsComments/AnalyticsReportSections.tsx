
import { ArrowDownRight, ArrowUpRight, Minus } from 'lucide-react'

export type ComparisonMetric = {
    current: number
    previous: number
    change: number
    change_percent: number | null
}

export type AnalyticsComparison = {
    period: {
        from: string
        to: string
    }
    submissions: ComparisonMetric
    moderations: ComparisonMetric
}

export type ArticleRanking = {
    news_post_id: number
    title: string
    slug: string | null
    total_comments: number
}

const formatter = new Intl.NumberFormat('bn-BD')

function MetricCard({
    title,
    metric,
}: {
    title: string
    metric: ComparisonMetric
}) {
    const positive = metric.change > 0
    const negative = metric.change < 0

    const Icon = positive
        ? ArrowUpRight
        : negative
          ? ArrowDownRight
          : Minus

    return (
        <article className="min-w-0 rounded-xl border border-gray-200 bg-white p-5">
            <p className="text-sm font-medium text-gray-500">
                {title}
            </p>

            <div className="mt-4 flex flex-wrap items-center gap-3">
                <span className="text-3xl font-bold text-gray-950">
                    {formatter.format(metric.current)}
                </span>

                <span
                    className={`inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold ${
                        positive
                            ? 'bg-green-50 text-green-700'
                            : negative
                              ? 'bg-red-50 text-red-700'
                              : 'bg-gray-100 text-gray-600'
                    }`}
                >
                    <Icon className="size-4" />

                    {metric.change_percent === null
                        ? 'শতকরা পরিবর্তন প্রযোজ্য নয়'
                        : `${formatter.format(Math.abs(metric.change_percent))}%`}
                </span>
            </div>

            <p className="mt-3 text-xs text-gray-500">
                আগের সময়: {formatter.format(metric.previous)}
                {' · '}
                পার্থক্য: {metric.change > 0 ? '+' : ''}
                {formatter.format(metric.change)}
            </p>
        </article>
    )
}

export function AnalyticsComparisonSection({
    comparison,
}: {
    comparison: AnalyticsComparison | null
}) {
    if (!comparison) return null

    return (
        <section className="space-y-4">
            <div>
                <h2 className="text-lg font-semibold text-gray-950">
                    পূর্ববর্তী সময়ের সঙ্গে তুলনা
                </h2>

                <p className="mt-1 text-sm text-gray-500">
                    তুলনামূলক সময়: {comparison.period.from}
                    {' — '}
                    {comparison.period.to}
                </p>
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <MetricCard
                    title="নতুন মন্তব্যের পরিবর্তন"
                    metric={comparison.submissions}
                />

                <MetricCard
                    title="মডারেশন কার্যক্রমের পরিবর্তন"
                    metric={comparison.moderations}
                />
            </div>
        </section>
    )
}

export function ArticleRankingsSection({
    articles,
}: {
    articles: ArticleRanking[]
}) {
    const max = Math.max(
        1,
        ...articles.map((article) => article.total_comments),
    )

    return (
        <section className="min-w-0 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 className="text-lg font-semibold text-gray-950">
                সর্বাধিক মন্তব্য পাওয়া সংবাদ
            </h2>

            <p className="mt-1 text-sm text-gray-500">
                নির্বাচিত সময়ে নতুন মন্তব্যের ভিত্তিতে শীর্ষ ১০টি সংবাদ।
            </p>

            {articles.length === 0 ? (
                <p className="py-10 text-center text-sm text-gray-500">
                    এই সময়ে কোনো সংবাদে মন্তব্য পাওয়া যায়নি।
                </p>
            ) : (
                <div className="mt-6 space-y-5">
                    {articles.map((article, index) => (
                        <div
                            key={article.news_post_id}
                            className="min-w-0"
                        >
                            <div className="mb-2 flex items-start justify-between gap-3">
                                <p className="min-w-0 text-sm font-medium leading-6 text-gray-800">
                                    <span className="mr-2 text-gray-400">
                                        {formatter.format(index + 1)}.
                                    </span>
                                    {article.title}
                                </p>

                                <span className="shrink-0 text-sm font-bold text-gray-950">
                                    {formatter.format(
                                        article.total_comments,
                                    )}
                                </span>
                            </div>

                            <div className="h-2 overflow-hidden rounded-full bg-gray-100">
                                <div
                                    className="h-full rounded-full bg-indigo-600"
                                    style={{
                                        width: `${
                                            (article.total_comments / max) *
                                            100
                                        }%`,
                                    }}
                                />
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </section>
    )
}
