import { EditorDocument } from "./document";
import { SocialCardPreset } from "./presets";
import {
    PreviewData,
} from "./types";

/**
 * Create a fresh editor document from a
 * ready-made social-card preset.
 *
 * The preset contains the layout.
 * previewData contains the actual news data.
 */
export function createSocialCardFromPreset(
    preset: SocialCardPreset,
    previewData: PreviewData
): EditorDocument {
    const document =
        structuredClone(
            preset.document
        );

    return {
        ...document,

        elements:
            document.elements.map(
                (element) => {
                    /*
                     * News image elements must explicitly
                     * use the selected news thumbnail.
                     */
                    if (
                        element.type === "image" &&
                        element.variable ===
                            "featured_image"
                    ) {
                        return {
                            ...element,

                            imageSource: "news",

                            imageUrl:
                                previewData.featured_image ||
                                null,
                        };
                    }

                    return {
                        ...element,
                    };
                }
            ),
    };
}