import {
    EditorDocument,
    DEFAULT_DOCUMENT,
    CanvasSettings,
    BackgroundSettings,
} from "./document";
import {
    TemplateElement,
} from "./types";


/**
 * Check whether a value is a plain object.
 */
function isObject(
    value: unknown
): value is Record<string, unknown> {
    return (
        typeof value === "object" &&
        value !== null &&
        !Array.isArray(value)
    );
}


/**
 * Create a safe copy of an editor document.
 */
export function serializeDocument(
    document: EditorDocument
): EditorDocument {
    return structuredClone(document);
}


/**
 * Normalize a single template element.
 *
 * This protects the editor when an older template
 * does not contain newer properties.
 */
function normalizeElement(
    element: Partial<TemplateElement>
): TemplateElement {
    return {
        id:
            element.id ??
            Date.now() + Math.random(),

        type:
            element.type ?? "text",

        variable:
            element.variable ?? null,

        text:
            element.text ?? "Text",

        x:
            Number(element.x) || 0,

        y:
            Number(element.y) || 0,

        width:
            Number(element.width) || 200,

        height:
            Number(element.height) || 80,

        color:
            element.color ?? "#111827",

        background:
            element.background ?? "#ffffff",

        fontSize:
            Number(element.fontSize) || 26,

        radius:
            Number(element.radius) || 8,

        fontWeight:
            Number(element.fontWeight) || undefined,

        borderRadius:
            typeof element.borderRadius === "string"
                ? element.borderRadius
                : undefined,

        textAlign:
            element.textAlign === "center" || element.textAlign === "right"
                ? element.textAlign
                : element.textAlign === "left"
                  ? "left"
                  : undefined,

        /*
         * Image element settings.
         *
         * These must be restored when an existing
         * template is opened again.
         */
        imageSource:
            element.imageSource === "custom"
                ? "custom"
                : "news",

        imageUrl:
            element.imageUrl ?? null,
    };
}


/**
 * Convert unknown JSON from the database into
 * a valid EditorDocument.
 *
 * Handles:
 *
 * - null / undefined
 * - malformed JSON strings
 * - primitive values
 * - arrays
 * - malformed canvas
 * - malformed background
 * - malformed elements
 */
export function deserializeDocument(
    json: unknown
): EditorDocument {

    /*
     * No JSON supplied.
     */
    if (
        json === null ||
        json === undefined
    ) {
        return structuredClone(
            DEFAULT_DOCUMENT
        );
    }


    /*
     * template_json may arrive as a JSON
     * string depending on the backend/database.
     */
    let sourceValue: unknown = json;


    if (typeof sourceValue === "string") {

        try {

            sourceValue =
                JSON.parse(
                    sourceValue
                );

        } catch {

            /*
             * Malformed JSON string.
             *
             * Never allow the renderer/editor
             * to crash because of invalid data.
             */
            return structuredClone(
                DEFAULT_DOCUMENT
            );
        }
    }


    /*
     * The document itself must be an object.
     *
     * Arrays and primitive values are invalid.
     */
    if (
        !isObject(
            sourceValue
        )
    ) {
        return structuredClone(
            DEFAULT_DOCUMENT
        );
    }


    const source =
    sourceValue as Record<
        string,
        unknown
    >;


    /*
     * Safely read canvas.
     */
    const sourceCanvas: Partial<CanvasSettings> =
        isObject(source.canvas)
            ? source.canvas as Partial<CanvasSettings>
            : {};


    /*
     * Safely read background.
     */
    const sourceBackground:
        Partial<BackgroundSettings> =
        isObject(source.background)
            ? source.background as Partial<BackgroundSettings>
            : {};


    /*
     * Only accept an actual array
     * for elements.
     */
    const sourceElements =
        Array.isArray(
            source.elements
        )
            ? source.elements
            : [];


    /*
     * Remove malformed element entries.
     *
     * normalizeElement() only receives
     * actual objects.
     */
    const validElements =
        sourceElements.filter(
            (
                element
            ): element is Record<
                string,
                unknown
            > =>
                isObject(element)
        );


    /*
     * Build a safe EditorDocument.
     */
    return {
        ...structuredClone(
            DEFAULT_DOCUMENT
        ),

        canvas: {
            ...DEFAULT_DOCUMENT.canvas,

            ...sourceCanvas,

            width:
                Number(
                    sourceCanvas.width
                ) ||
                DEFAULT_DOCUMENT.canvas.width,

            height:
                Number(
                    sourceCanvas.height
                ) ||
                DEFAULT_DOCUMENT.canvas.height,
        },

        background: {
            ...DEFAULT_DOCUMENT.background,

            ...sourceBackground,
        },

        elements:
        validElements.map(
            (element) =>
                normalizeElement(
                    element as Partial<TemplateElement>
                )
        ),
    };
}


/**
 * Convert the editor document into the fields
 * expected by SocialCardTemplate.
 */
export function exportTemplatePayload(
    document: EditorDocument
) {
    return {
        width:
            document.canvas.width,

        height:
            document.canvas.height,

        background_type:
            document.background.type,

        background_color:
            document.background.color,

        background_image:
            document.background.image,

        template_json:
            serializeDocument(
                document
            ),
    };
}


/**
 * Import a SocialCardTemplate payload.
 */
export function importTemplatePayload(
    payload: unknown
): EditorDocument {

    /*
     * Invalid payload.
     */
    if (
        !isObject(payload)
    ) {
        return structuredClone(
            DEFAULT_DOCUMENT
        );
    }


    const source =
        payload as {
            template_json?: unknown;
        };


    /*
     * Let deserializeDocument()
     * handle all JSON validation.
     */
    return deserializeDocument(
        source.template_json
    );
}