import type { AnalyticsFilterValues } from './AnalyticsFilters'

export function analyticsQuery(filters: AnalyticsFilterValues): Record<string, string | number> {
    const params: Record<string, string | number> = {
        period: filters.period,
        compare: filters.compare ? 1 : 0,
    }

    if (filters.period === 'custom') {
        params.date_from = filters.date_from
        params.date_to = filters.date_to
    }

    if (filters.moderator_id !== null) params.moderator_id = filters.moderator_id
    if (filters.news_post_id !== null) params.news_post_id = filters.news_post_id

    return params
}
