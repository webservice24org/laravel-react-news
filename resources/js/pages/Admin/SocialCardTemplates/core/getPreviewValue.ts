import {
    PreviewData,
    TemplateElement,
} from "./types";

export function getPreviewValue(
    element: TemplateElement,
    previewData?: PreviewData
): string {
    /*
     * Image elements can use either:
     *
     * 1. News thumbnail
     * 2. Custom uploaded image
     */
    if (element.type === "image") {
        if (
            element.imageSource === "custom" &&
            element.imageUrl
        ) {
            return element.imageUrl;
        }

        return (
            previewData?.featured_image ??
            element.text ??
            ""
        );
    }

    /*
     * Existing smart-variable behavior.
     */
    if (
        element.variable &&
        previewData
    ) {
        const value =
            previewData[
                element.variable
            ];

        if (
            value !== undefined &&
            value !== null
        ) {
            return String(value);
        }
    }

    return element.text || "";
}