import { createMagazineApi, MagazineApiError } from './api';
import type { Edition, Pagination } from './contracts';

export const articleRoles = ['standard', 'highlighted', 'featured'] as const;
export type ArticleRole = typeof articleRoles[number];
export interface AssignedArticle {
    id: number;
    news_post_id: number;
    news_title: string;
    slug: string;
    status: string;
    is_active: boolean;
    published_at: string | null;
    position: number;
    role: ArticleRole;
}
export interface CandidateArticle {
    id: number;
    news_title: string;
    slug: string;
    published_at: string;
    status: 'published';
    is_active: true;
}
export interface CandidateFilters { mode: 'manual' | 'automatic'; allow_outside_period: boolean; search?: string; category_id?: number; page: number; per_page: number }
export interface PreviewAssignment { newsPostId: number; role: ArticleRole; position: number }
export interface AutomaticPreview {
    editionId: number;
    version: number;
    asOf: string;
    limit: number;
    categoryId: number | null;
    eligible: number;
    existing: PreviewAssignment[];
    additions: PreviewAssignment[];
    finalCount: number;
}
export interface EditorialSnapshot { edition: Edition; articles: AssignedArticle[] }
export interface EditorialInput { version: number; ordered_article_ids?: number[]; roles?: { article_id: number; role: ArticleRole }[] }
const invalid = (): never => { throw new MagazineApiError(0, 'invalid_article_response'); };
const conflict = (): never => { throw new MagazineApiError(409, 'stale_version'); };
function record(value: unknown): value is Record<string, unknown> { return typeof value === 'object' && value !== null && !Array.isArray(value); }
function integer(value: unknown, min = 1, max = Number.MAX_SAFE_INTEGER): value is number { return typeof value === 'number' && Number.isSafeInteger(value) && value >= min && value <= max; }
function role(value: unknown): value is ArticleRole { return typeof value === 'string' && articleRoles.some(item => item === value); }
function page<T>(value: unknown, parse: (row: unknown) => T, expectedPage: number, perPage: number): Pagination<T> {
    if (!record(value) || !Array.isArray(value.data) || !integer(value.total, 0) || value.current_page !== expectedPage || value.per_page !== perPage || !integer(value.last_page) || value.last_page !== Math.max(1, Math.ceil(value.total / perPage)) || value.data.length !== Math.max(0, Math.min(perPage, value.total - (expectedPage - 1) * perPage))) return invalid();
    return { data: value.data.map(parse), total: value.total, current_page: expectedPage, per_page: perPage, last_page: value.last_page };
}
function assigned(value: unknown): AssignedArticle {
    if (!record(value) || !integer(value.id) || !integer(value.news_post_id) || !integer(value.position, 1, 4294967295) || !role(value.role) || typeof value.news_title !== 'string' || typeof value.slug !== 'string' || typeof value.status !== 'string' || !(value.published_at === null || typeof value.published_at === 'string') || ![true, false, 0, 1].includes(value.is_active as boolean | number)) return invalid();
    return { id: value.id, news_post_id: value.news_post_id, position: value.position, role: value.role, news_title: value.news_title, slug: value.slug, status: value.status, published_at: value.published_at, is_active: value.is_active === true || value.is_active === 1 };
}
function candidate(value: unknown): CandidateArticle {
    if (!record(value) || !integer(value.id) || typeof value.news_title !== 'string' || typeof value.slug !== 'string' || typeof value.published_at !== 'string' || value.status !== 'published' || value.is_active !== true) return invalid();
    return { id: value.id, news_title: value.news_title, slug: value.slug, published_at: value.published_at, status: value.status, is_active: true };
}
function previewAssignment(value: unknown): PreviewAssignment {
    if (!record(value) || !integer(value.newsPostId) || !integer(value.position, 1, 4294967295) || !role(value.role)) return invalid();
    return { newsPostId: value.newsPostId, role: value.role, position: value.position };
}
function unique(ids: number[]): boolean { return new Set(ids).size === ids.length; }
function data(value: unknown): unknown { return record(value) ? value.data : invalid(); }
export function createArticleApi(base: string, editionId: number) {
    const api = createMagazineApi(base);
    const request = api.articleRequest;
    async function candidates(filters: CandidateFilters, signal?: AbortSignal) {
        const result = page(await request(editionId, '/candidates', 'GET', { ...filters, allow_outside_period: filters.allow_outside_period ? 1 : 0 }, undefined, signal), candidate, filters.page, filters.per_page);
        if (!unique(result.data.map(row => row.id))) return invalid();
        return result;
    }
    async function mutation<T extends { version: number }>(suffix: '/assign' | '/assignments' | '/editorial' | '/automatic/commit', method: 'POST' | 'PATCH' | 'DELETE', body: T) {
        const row = data(await request(editionId, suffix, method, undefined, body));
        if (!record(row) || row.id !== editionId || !integer(row.version, 1, 4294967295) || (row.version !== body.version && row.version !== body.version + 1)) return invalid();
        return row.version;
    }
    return {
        snapshot: async (signal?: AbortSignal): Promise<EditorialSnapshot> => {
            const { data: edition } = await api.show(editionId, signal);
            const articles: AssignedArticle[] = [];
            let total = 0;
            let last = 1;
            for (let current = 1; current <= last; current++) {
                const response = await request(editionId, '', 'GET', { page: current, per_page: 100 }, undefined, signal);
                if (!record(response) || response.version !== edition.version) return conflict();
                const result = page(response, assigned, current, 100);
                if (current === 1) { total = result.total; last = result.last_page; }
                if (total > 10000) throw new MagazineApiError(0, 'editorial_limit');
                if (result.total !== total || result.last_page !== last) return conflict();
                articles.push(...result.data);
            }
            const { data: final } = await api.show(editionId, signal);
            if (final.version !== edition.version || final.status !== edition.status || articles.length !== total || !unique(articles.map(row => row.news_post_id)) || !unique(articles.map(row => row.id)) || articles.some((row, i) => i > 0 && row.position <= articles[i - 1].position)) return conflict();
            return { edition: final, articles };
        },
        candidates,
        preview: async (snapshot: EditorialSnapshot, limit: number, categoryId?: number, signal?: AbortSignal) => {
            const row = data(await request(editionId, '/automatic/preview', 'POST', undefined, { limit, category_id: categoryId }, signal));
            if (!record(row) || row.editionId !== editionId || !integer(row.version, 1, 4294967295) || typeof row.asOf !== 'string' || !/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/.test(row.asOf) || row.limit !== limit || row.categoryId !== (categoryId ?? null) || !integer(row.eligible, 0) || !Array.isArray(row.existing) || !Array.isArray(row.additions) || !integer(row.finalCount, 0)) return invalid();
            const existing = row.existing.map(previewAssignment);
            const additions = row.additions.map(previewAssignment);
            const expected = snapshot.articles.map(a => ({ newsPostId: a.news_post_id, role: a.role, position: a.position }));
            if (row.version !== snapshot.edition.version || JSON.stringify(existing) !== JSON.stringify(expected)) return conflict();
            const all = [...existing, ...additions];
            if (additions.length !== Math.min(limit, row.eligible) || row.finalCount !== all.length || !unique(all.map(a => a.newsPostId)) || all.some((a, i) => i > 0 && a.position <= all[i - 1].position) || additions.some(a => a.role !== 'standard')) return invalid();
            const preview: AutomaticPreview = { editionId, version: row.version, asOf: row.asOf, limit, categoryId: categoryId ?? null, eligible: row.eligible, existing, additions, finalCount: row.finalCount };
            // The accepted preview endpoint returns identities, not titles. Resolve titles from the same candidate query and refuse a changed selection.
            const titles = await candidates({ mode: 'automatic', allow_outside_period: false, category_id: categoryId, page: 1, per_page: limit }, signal);
            if (titles.total !== preview.eligible || JSON.stringify(titles.data.map(a => a.id)) !== JSON.stringify(additions.map(a => a.newsPostId))) return conflict();
            return { preview, titles: titles.data };
        },
        commit: (preview: AutomaticPreview) => mutation('/automatic/commit', 'POST', { version: preview.version, as_of: preview.asOf, limit: preview.limit, category_id: preview.categoryId, article_ids: preview.additions.map(a => a.newsPostId), existing: preview.existing }),
        assign: (input: { version: number; article_ids: number[]; role: ArticleRole; allow_outside_period: boolean }) => mutation('/assign', 'POST', input),
        remove: (input: { version: number; article_ids: number[] }) => mutation('/assignments', 'DELETE', input),
        editorial: (input: EditorialInput) => mutation('/editorial', 'PATCH', input),
    };
}
