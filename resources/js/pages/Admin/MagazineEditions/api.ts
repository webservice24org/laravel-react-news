import type { AuditEvent, AuditFilters, DataResponse, DraftInput, DraftResult, Edition, EditionFilters, GenerationCandidate, MetadataInput, Pagination } from './contracts';

export class MagazineApiError extends Error {
    constructor(public readonly status: number, public readonly code: string, public readonly errors: Record<string, string[]> = {}) {
        super(code);
        this.name = 'MagazineApiError';
    }
}

function object(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function id(value: number): string {
    if (!Number.isSafeInteger(value) || value < 1) throw new MagazineApiError(0, 'invalid_id');
    return String(value);
}

function pagination<T>(value: unknown): Pagination<T> {
    if (!object(value) || !Array.isArray(value.data) || !['total', 'current_page', 'per_page', 'last_page'].every(key => typeof value[key] === 'number' && Number.isSafeInteger(value[key]) && Number(value[key]) >= (key === 'total' ? 0 : 1))) {
        throw new MagazineApiError(0, 'invalid_response');
    }
    return value as unknown as Pagination<T>;
}

function metadataEdition(value: unknown, expectedId: number): Edition {
    if (!object(value) || value.id !== expectedId || typeof value.version !== 'number' || !Number.isSafeInteger(value.version) || value.version < 1 || typeof value.title !== 'string' || typeof value.slug !== 'string' || typeof value.edition_key !== 'string' || typeof value.period_start !== 'string' || typeof value.period_end !== 'string' || typeof value.status !== 'string' || !['draft', 'published', 'archived'].includes(value.status) || typeof value.edition_type !== 'string' || !['weekly', 'monthly'].includes(value.edition_type) || ![value.description, value.cover_image].every(v => v === null || typeof v === 'string')) throw new MagazineApiError(0, 'invalid_response');
    return value as unknown as Edition;
}

function auditAssignment(value: unknown): boolean {
    return object(value) && typeof value.news_post_id === 'number' && Number.isSafeInteger(value.news_post_id) && value.news_post_id > 0 && typeof value.position === 'number' && Number.isSafeInteger(value.position) && value.position > 0 && value.position <= 4294967295 && ['featured', 'highlighted', 'standard'].includes(String(value.role));
}

function auditEvent(value: unknown, edition: number, expectedEvent?: number): AuditEvent {
    if (!object(value) || value.edition_id !== edition || typeof value.id !== 'number' || !Number.isSafeInteger(value.id) || value.id < 1 || (expectedEvent !== undefined && value.id !== expectedEvent) || !['create', 'update_metadata', 'assign_articles', 'remove_articles', 'update_editorial', 'assign_automatic_articles', 'publish', 'archive', 'restore'].includes(String(value.action)) || typeof value.previous_version !== 'number' || !Number.isSafeInteger(value.previous_version) || value.previous_version < 0 || typeof value.new_version !== 'number' || !Number.isSafeInteger(value.new_version) || value.new_version !== value.previous_version + 1 || !object(value.actor) || !['administrator', 'deleted', 'system', 'unknown'].includes(String(value.actor.type)) || !(value.actor.id === null || (typeof value.actor.id === 'number' && Number.isSafeInteger(value.actor.id) && value.actor.id > 0)) || !(value.actor.name === null || typeof value.actor.name === 'string') || !(value.created_at === null || typeof value.created_at === 'string')) throw new MagazineApiError(0, 'invalid_response');
    const lifecycle = ['publish', 'archive', 'restore'].includes(String(value.action));
    if (lifecycle ? typeof value.lifecycle_integrity !== 'boolean' : value.lifecycle_integrity !== undefined && value.lifecycle_integrity !== null) throw new MagazineApiError(0, 'invalid_response');
    for (const snapshot of [value.before_snapshot, value.after_snapshot]) {
        if (snapshot === null) continue;
        if (!object(snapshot) || !Object.values(snapshot).every(v => v === null || typeof v === 'string' || typeof v === 'number')) throw new MagazineApiError(0, 'invalid_response');
    }
    if (Array.isArray(value.changed_fields)) {
        if (value.changed_fields.length !== 0) throw new MagazineApiError(0, 'invalid_response');
    } else {
        if (!object(value.changed_fields)) throw new MagazineApiError(0, 'invalid_response');
        for (const [field, diff] of Object.entries(value.changed_fields)) {
            if (!(lifecycle ? ['status', 'published_at', 'archived_at'] : ['title', 'slug', 'description', 'cover_image']).includes(field) || !object(diff) || ![diff.before, diff.after].every(v => v === null || typeof v === 'string')) throw new MagazineApiError(0, 'invalid_response');
        }
    }
    for (const rows of [value.before_assignments, value.after_assignments]) {
        if (rows !== null && (!Array.isArray(rows) || !rows.every(auditAssignment))) throw new MagazineApiError(0, 'invalid_response');
    }
    if (value.assignment_changes !== null && (!Array.isArray(value.assignment_changes) || !value.assignment_changes.every(change => object(change) && typeof change.news_post_id === 'number' && Number.isSafeInteger(change.news_post_id) && change.news_post_id > 0 && ['added', 'removed', 'updated'].includes(String(change.kind)) && (change.before === null || (auditAssignment(change.before) && object(change.before) && change.before.news_post_id === change.news_post_id)) && (change.after === null || (auditAssignment(change.after) && object(change.after) && change.after.news_post_id === change.news_post_id)) && (change.kind === 'added' ? change.before === null && change.after !== null : change.kind === 'removed' ? change.before !== null && change.after === null : change.before !== null && change.after !== null)))) throw new MagazineApiError(0, 'invalid_response');
    if (lifecycle && value.lifecycle_integrity === false && (!Array.isArray(value.changed_fields) || value.changed_fields.length !== 0 || value.before_assignments !== null || value.after_assignments !== null || value.assignment_changes !== null)) throw new MagazineApiError(0, 'invalid_response');
    if (lifecycle && value.lifecycle_integrity === true && (!object(value.before_snapshot) || !object(value.after_snapshot) || String(value.before_snapshot.version) !== String(value.previous_version) || String(value.after_snapshot.version) !== String(value.new_version) || String(value.before_snapshot.id) !== String(edition) || String(value.after_snapshot.id) !== String(edition) || !Array.isArray(value.before_assignments) || !Array.isArray(value.after_assignments) || !Array.isArray(value.assignment_changes) || value.assignment_changes.length !== 0 || !object(value.changed_fields) || !object(value.changed_fields.status))) throw new MagazineApiError(0, 'invalid_response');
    return value as unknown as AuditEvent;
}

export type LifecycleAction = 'publish' | 'archive' | 'restore';
export type LifecycleIssue = { code: string; newsPostId: number | null };
export type LifecycleReadiness = { editionId: number; version: number; asOf: string; ready: boolean; articleCount: number; eligibleCount: number; blockers: LifecycleIssue[]; warnings: LifecycleIssue[] };
export type LifecycleResult = { id: number; version: number; status: 'published' | 'archived'; published_at: string; archived_at: string | null };
function lifecycleVersion(version: number): number {
    if (!Number.isSafeInteger(version) || version < 1 || version > 4294967295) throw new MagazineApiError(0, 'invalid_version');
    return version;
}

// The listing action is the operator's intent, not a mutable server response.
export function lifecycleActionFor(status: Edition['status']): LifecycleAction {
    return status === 'draft' ? 'publish' : status === 'published' ? 'archive' : 'restore';
}
export function lifecycleCanConfirm(intent: LifecycleAction, row: Edition | null, readiness: LifecycleReadiness | null): boolean {
    if (!row || lifecycleActionFor(row.status) !== intent || !Number.isSafeInteger(row.version) || row.version < 1 || row.version >= 4294967295) return false;
    return intent !== 'publish' || (readiness !== null && readiness.editionId === row.id && readiness.version === row.version && readiness.ready && readiness.blockers.length === 0 && readiness.articleCount > 0 && readiness.eligibleCount === readiness.articleCount);
}
function lifecycleTimestamp(value: unknown): value is string {
    if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(value) || value.startsWith('0000')) return false;
    const iso = value.replace(' ', 'T') + 'Z';
    const time = Date.parse(iso);
    return Number.isFinite(time) && new Date(time).toISOString() === iso.replace('Z', '.000Z');
}

// Model reads can contain ISO timestamps while lifecycle writes return local SQL timestamps.
export function lifecycleDisplayTime(value: string): string {
    if (lifecycleTimestamp(value)) return value;
    if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/.test(value) || !Number.isFinite(Date.parse(value))) return 'Unavailable';
    return new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Dhaka', year: 'numeric', month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }).format(new Date(value));
}

export function createMagazineApi(base: string) {
    async function request<T>(suffix = '', method: 'GET' | 'POST' | 'PATCH' | 'DELETE' = 'GET', query?: object, body?: object, signal?: AbortSignal, onStatus?: (status: number) => void): Promise<T> {
        const url = new URL(base.replace(/\/$/, '') + suffix, window.location.origin);
        if (url.origin !== window.location.origin) throw new MagazineApiError(0, 'invalid_origin');
        for (const [key, value] of Object.entries(query ?? {})) {
            if (value !== undefined && value !== null) url.searchParams.set(key, String(value));
        }
        const headers: Record<string, string> = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (method !== 'GET') {
            const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
            if (!token) throw new MagazineApiError(419, 'csrf_token_missing');
            headers['X-CSRF-TOKEN'] = token;
            if (!(body instanceof FormData)) headers['Content-Type'] = 'application/json';
        }
        const response = await fetch(url, { method, headers, credentials: 'same-origin', cache: 'no-store', redirect: 'error', signal, body: method === 'GET' ? undefined : body instanceof FormData ? body : JSON.stringify(body ?? {}) });
        const data: unknown = await response.json().catch(() => null);
        if (!response.ok) {
            const code = object(data) && typeof data.code === 'string' ? data.code : `http_${response.status}`;
            const fields: Record<string, string[]> = Object.create(null) as Record<string, string[]>;
            if (object(data) && object(data.errors)) {
                for (const [key, value] of Object.entries(data.errors)) {
                    if (Array.isArray(value) && value.every(item => typeof item === 'string')) fields[key] = value as string[];
                }
            }
            throw new MagazineApiError(response.status, code, fields);
        }
        if (!object(data) || !('data' in data)) throw new MagazineApiError(0, 'invalid_response');
        onStatus?.(response.status);
        return data as T;
    }
    return {
        lifecycleReadiness: async (edition: number, version: number, signal?: AbortSignal) => {
            const result = await request<DataResponse<unknown>>(`/${id(edition)}/lifecycle/readiness`, 'GET', { version: lifecycleVersion(version) }, undefined, signal);
            const row = result.data;
            const issue = (v: unknown) => object(v) && typeof v.code === 'string' && /^[a-z_]+$/.test(v.code) && (v.newsPostId === null || (typeof v.newsPostId === 'number' && Number.isSafeInteger(v.newsPostId) && v.newsPostId > 0));
            if (!object(row) || row.editionId !== edition || row.version !== version || typeof row.asOf !== 'string' || !Number.isFinite(Date.parse(row.asOf)) || typeof row.ready !== 'boolean' || typeof row.articleCount !== 'number' || !Number.isSafeInteger(row.articleCount) || row.articleCount < 0 || typeof row.eligibleCount !== 'number' || !Number.isSafeInteger(row.eligibleCount) || row.eligibleCount < 0 || row.eligibleCount > row.articleCount || !Array.isArray(row.blockers) || !row.blockers.every(issue) || !Array.isArray(row.warnings) || !row.warnings.every(issue) || row.ready !== (row.blockers.length === 0) || (row.ready && (row.articleCount === 0 || row.eligibleCount !== row.articleCount))) throw new MagazineApiError(0, 'invalid_response');
            return row as unknown as LifecycleReadiness;
        },
        lifecycleMutate: async (edition: number, version: number, action: LifecycleAction) => {
            if (!['publish', 'archive', 'restore'].includes(action)) throw new MagazineApiError(0, 'invalid_action');
            if (lifecycleVersion(version) === 4294967295) throw new MagazineApiError(0, 'version_limit');
            const row = (await request<DataResponse<unknown>>(`/${id(edition)}/lifecycle/${action}`, 'POST', undefined, { version: lifecycleVersion(version) })).data;
            if (!object(row) || row.id !== edition || row.version !== version + 1 || row.status !== (action === 'archive' ? 'archived' : 'published') || !lifecycleTimestamp(row.published_at) || (action === 'archive' ? (!lifecycleTimestamp(row.archived_at) || row.archived_at < row.published_at) : row.archived_at !== null)) throw new MagazineApiError(0, 'invalid_response');
            return row as unknown as LifecycleResult;
        },
        articleRequest: (edition: number, suffix: '' | '/candidates' | '/automatic/preview' | '/automatic/commit' | '/assign' | '/assignments' | '/editorial', method: 'GET' | 'POST' | 'PATCH' | 'DELETE', query?: object, body?: object, signal?: AbortSignal) => request<unknown>(`/${id(edition)}/articles${suffix}`, method, query, body, signal),
        list: async (filters: EditionFilters = {}, signal?: AbortSignal) => {
            const page = pagination<Edition>(await request('', 'GET', filters, undefined, signal));
            const seen = new Set<number>();
            for (const row of page.data) {
                if (!object(row) || typeof row.id !== 'number' || !Number.isSafeInteger(row.id) || row.id < 1 || seen.has(row.id)) throw new MagazineApiError(0, 'invalid_response');
                metadataEdition(row, row.id);
                seen.add(row.id);
            }
            if (page.data.length > page.per_page || page.data.length > page.total) throw new MagazineApiError(0, 'invalid_response');
            return page;
        },
        show: async (edition: number, signal?: AbortSignal) => ({ data: metadataEdition((await request<DataResponse<Edition>>(`/${id(edition)}`, 'GET', undefined, undefined, signal)).data, edition) }),
        create: async (input: DraftInput) => {
            let status = 0;
            const result = await request<DataResponse<DraftResult>>('', 'POST', undefined, input, undefined, value => { status = value; });
            const row = result.data;
            const expectedKey = input.type === 'weekly' ? `weekly-${input.year}-w${String(input.week).padStart(2, '0')}` : `monthly-${input.year}-${String(input.month).padStart(2, '0')}`;
            if ((status !== 200 && status !== 201) || !object(row) || !Number.isSafeInteger(row.id) || row.id < 1 || row.edition_key !== expectedKey || row.edition_type !== input.type || row.year !== input.year || typeof row.title !== 'string' || !['draft', 'published', 'archived'].includes(row.status) || (status === 201 && (row.status !== 'draft' || row.version !== 1))) throw new MagazineApiError(0, 'invalid_response');
            return { ...result, created: status === 201 };
        },
        preview: async (signal?: AbortSignal) => {
            const result = await request<DataResponse<GenerationCandidate[]>>('/generation-preview', 'GET', undefined, undefined, signal);
            if (!Array.isArray(result.data) || result.data.length !== 2 || !result.data.every(row => object(row) && typeof row.key === 'string' && typeof row.start === 'string' && typeof row.end === 'string' && typeof row.exists === 'boolean') || !/^weekly-\d{4}-w\d{2}$/.test(result.data[0].key) || !/^monthly-\d{4}-\d{2}$/.test(result.data[1].key)) throw new MagazineApiError(0, 'invalid_response');
            return result;
        },
        generate: async (expected?: { expected_weekly_key: string; expected_monthly_key: string }) => {
            let status = 0;
            const result = await request<DataResponse<DraftResult[]>>('/generate', 'POST', undefined, expected, undefined, value => { status = value; });
            if ((status !== 200 && status !== 201) || !Array.isArray(result.data) || result.data.length !== 2 || !result.data.every(row => object(row) && Number.isSafeInteger(row.id) && row.id > 0 && typeof row.edition_key === 'string' && ['draft', 'published', 'archived'].includes(row.status)) || (expected && (result.data[0].edition_key !== expected.expected_weekly_key || result.data[1].edition_key !== expected.expected_monthly_key))) throw new MagazineApiError(0, 'invalid_response');
            return { ...result, created: status === 201 };
        },
        update: async (edition: number, input: MetadataInput) => ({ data: metadataEdition((await request<DataResponse<Edition>>(`/${id(edition)}`, 'PATCH', undefined, input)).data, edition) }),
        updateCover: async (edition: number, input: MetadataInput, file: File) => {
            const body = new FormData();
            for (const [key, value] of Object.entries(input)) {
                if (key !== 'cover_image' && value !== undefined) body.set(key, value === null ? '' : String(value));
            }
            body.set('cover_file', file);
            return { data: metadataEdition((await request<DataResponse<Edition>>(`/${id(edition)}/cover`, 'POST', undefined, body)).data, edition) };
        },
        history: async (edition: number, filters: AuditFilters = {}, signal?: AbortSignal) => {
            const page = pagination<AuditEvent>(await request(`/${id(edition)}/history`, 'GET', filters, undefined, signal));
            return { ...page, data: page.data.map(row => auditEvent(row, edition)) };
        },
        event: async (edition: number, event: number, signal?: AbortSignal) => ({ data: auditEvent((await request<DataResponse<AuditEvent>>(`/${id(edition)}/history/${id(event)}`, 'GET', undefined, undefined, signal)).data, edition, event) }),
    };
}
