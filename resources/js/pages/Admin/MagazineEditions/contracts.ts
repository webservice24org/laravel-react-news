export type EditionType = 'weekly' | 'monthly';
export type EditionStatus = 'draft' | 'published' | 'archived';
export type AuditAction = 'create' | 'update_metadata' | 'assign_articles' | 'remove_articles' | 'update_editorial' | 'assign_automatic_articles' | 'publish' | 'archive' | 'restore';
export type MetadataField = 'title' | 'slug' | 'description' | 'cover_image';

export type AuditField = MetadataField | 'status' | 'published_at' | 'archived_at';

export interface Edition {
    id: number;
    homepage_layout_id: number;
    edition_type: EditionType;
    edition_key: string;
    year: number;
    month: number | null;
    week: number | null;
    period_start: string;
    period_end: string;
    title: string;
    slug: string;
    description: string | null;
    cover_image: string | null;
    status: EditionStatus;
    version: number;
    published_at: string | null;
    archived_at: string | null;
    created_by: number | null;
    updated_by: number | null;
    created_at: string | null;
    updated_at: string | null;
}

// Newly inserted Eloquent models may omit nullable database-default fields until reloaded.
export type DraftResult = Omit<Edition, 'description' | 'cover_image' | 'published_at' | 'archived_at'> & Partial<Pick<Edition, 'description' | 'cover_image' | 'published_at' | 'archived_at'>>;

export interface Pagination<T> {
    data: T[];
    total: number;
    current_page: number;
    per_page: number;
    last_page: number;
}

export type EditionFilters = {
    search?: string;
    status?: EditionStatus;
    page?: number;
    per_page?: number;
} & ({ type?: EditionType; year?: number; week?: never } | { type: 'weekly'; year: number; week: number })
    & ({ calendar_year?: never; calendar_month?: never } | { calendar_year: number; calendar_month: number });

export type DraftInput = { type: 'weekly'; year: number; week: number; month?: never }
    | { type: 'monthly'; year: number; month: number; week?: never };

export type MetadataInput = { version: number; title?: string; slug?: string; description?: string | null; cover_image?: string | null };
export interface GenerationCandidate { key: string; start: string; end: string; exists: boolean }
export interface AuditActor { type: 'administrator' | 'deleted' | 'system' | 'unknown'; id: number | null; name: string | null }
export interface AuditAssignment {
    news_post_id: number;
    position: number;
    role: 'featured' | 'highlighted' | 'standard';
}
export interface AuditAssignmentChange {
    news_post_id: number;
    before: AuditAssignment | null;
    after: AuditAssignment | null;
    kind: 'added' | 'removed' | 'updated';
}
export interface AuditEvent {
    lifecycle_integrity?: boolean | null;
    before_assignments: AuditAssignment[] | null;
    after_assignments: AuditAssignment[] | null;
    assignment_changes: AuditAssignmentChange[] | null;
    id: number;
    edition_id: number;
    action: AuditAction;
    previous_version: number;
    new_version: number;
    actor: AuditActor;
    created_at: string | null;
    before_snapshot: Partial<Edition> | null;
    after_snapshot: Partial<Edition> | null;
    changed_fields: Partial<Record<AuditField, { before: string | null; after: string | null }>> | [];
}
export interface AuditFilters { action?: AuditAction; page?: number; per_page?: number }
export interface DataResponse<T> { data: T }
