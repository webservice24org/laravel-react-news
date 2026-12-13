declare function route(
    name: string,
    params?: any
): string;

import { router } from "@inertiajs/react";

export interface SaveTemplatePayload {
    name: string;
    slug: string;
    status: boolean;
    width: number;
    height: number;
    background_type: string;
    background_color: string | null;
    background_image: string | null;
    template_json: any;
}

export interface SaveTemplateOptions {
    onStart?: () => void;
    onSuccess?: () => void;
    onError?: () => void;
    onFinish?: () => void;
}

/**
 * Open an existing template in the editor.
 */
export function openTemplate(id: number) {
    router.visit(
        route(
            "admin.social-card-templates.edit",
            id
        )
    );
}

/**
 * Open a new blank template editor.
 */
export function createTemplate() {
    router.visit(
        route(
            "admin.social-card-templates.create"
        )
    );
}

/**
 * Return to the template listing.
 */
export function backToTemplates() {
    router.visit(
        route(
            "admin.social-card-templates.index"
        )
    );
}

/**
 * Refresh the currently loaded template.
 */
export function refreshTemplate() {
    router.reload({
        only: ["template"],
    });
}

/**
 * Save a template.
 *
 * If an ID exists, update the existing template.
 * Otherwise create a new template.
 *
 * After creating, Laravel redirects to the new
 * template's edit page.
 */
export function saveTemplate(
    payload: SaveTemplatePayload,
    id?: number,
    options?: SaveTemplateOptions
) {
    if (id) {
    router.put(
        route(
            "admin.social-card-templates.update",
            id
        ),
        payload as Record<string, any>,
        {
            preserveScroll: true,

            onStart: options?.onStart,

            onSuccess: options?.onSuccess,

            onError: options?.onError,

            onFinish: options?.onFinish,
        }
    );

    return;
}

    router.post(
    route(
        "admin.social-card-templates.store"
    ),
    payload as Record<string, any>,
    {
        preserveScroll: true,

        onStart: options?.onStart,

        onSuccess: options?.onSuccess,

        onError: options?.onError,

        onFinish: options?.onFinish,
    }
);
}

export interface DuplicateTemplateOptions {
    onStart?: () => void;
    onSuccess?: () => void;
    onError?: () => void;
    onFinish?: () => void;
}

export function duplicateTemplate(
    id: number,
    options?: DuplicateTemplateOptions
) {
    router.post(
        route(
            "admin.social-card-templates.duplicate",
            id
        ),
        {},
        {
            preserveScroll: true,

            onStart: options?.onStart,

            onSuccess: options?.onSuccess,

            onError: options?.onError,

            onFinish: options?.onFinish,
        }
    );
}

export function deleteTemplate(
    id: number,
    options?: {
        onSuccess?: () => void;
        onError?: () => void;
        onFinish?: () => void;
    }
) {
    router.delete(
        route(
            "admin.social-card-templates.destroy",
            id
        ),
        {
            preserveScroll: true,

            onSuccess: options?.onSuccess,

            onError: options?.onError,

            onFinish: options?.onFinish,
        }
    );
}