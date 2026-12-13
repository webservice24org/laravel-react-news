import { EditorDocument } from "./document";

export interface SocialCardPreset {
    key: string;
    name: string;
    description: string;
    document: EditorDocument;
}

/**
 * Ready-made social-card formats.
 *
 * These are layout definitions only.
 *
 * News data is NOT stored here.
 * The existing smart variables will provide:
 *
 * {category}
 * {published_at}
 * {title}
 * {featured_image}
 * etc.
 */
export const SOCIAL_CARD_PRESETS: SocialCardPreset[] = [
    {
        key: "red-news-card",

        name: "Red News Card",

        description:
            "Red social card with large news image, title and comment CTA.",

        document: {
            canvas: {
                width: 1200,
                height: 1260,
            },

            background: {
                type: "color",
                color: "#ff0000",
                image: null,
            },

            elements: [
                /*
                 * ================================================
                 * TOP LEFT CATEGORY
                 * ================================================
                 */
                {
                    id: "red-category",

                    type: "category",

                    variable: "category",

                    text: "{category}",

                    x: 60,

                    y: 40,

                    width: 260,

                    height: 100,

                    color: "#ff0000",

                    background: "#ffffff",

                    fontSize: 48,

                    radius: 18,
                },

                /*
                 * ================================================
                 * TOP RIGHT Logo
                 * ================================================
                 *
                 * This is intentionally static for now.
                 *
                 * We can later turn this into another
                 * configurable smart variable if required.
                 */
                

                {
                id: "red-logo",

                type: "logo",

                variable: "logo",

                text: "{logo}",

               x: 925,
                y: 58,

                width: 260,
                height: 100,

                color: "#111827",

                background: "#ffffff",

                fontSize: 26,

                radius: 18,
            },

                /*
                 * ================================================
                 * MAIN NEWS IMAGE
                 * ================================================
                 */
                {
                    id: "red-featured-image",

                    type: "image",

                    variable: "featured_image",

                    text: "{featured_image}",

                    x: 25,

                    y: 198,

                    width: 1150,

                    height: 750,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 26,

                    radius: 18,

                    imageSource: "news",

                    imageUrl: null,
                },

                /*
                 * ================================================
                 * PUBLISHED DATE
                 * ================================================
                 */
                {
                    id: "red-published-date",

                    type: "text",

                    variable: "published_at",

                    text: "{published_at}",

                    x: 95,

                    y: 255,

                    width: 300,

                    height: 60,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 38,

                    radius: 18,
                },

                /*
                 * ================================================
                 * NEWS TITLE
                 * ================================================
                 */
                {
                    id: "red-title",

                    type: "title",

                    variable: "title",

                    text: "{title}",

                    x: 175,

                    y: 900,

                    width: 850,

                    height: 105,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 38,

                    radius: 18,
                },

                /*
                 * ================================================
                 * CTA
                 * ================================================
                 */
                {
                    id: "red-cta",

                    type: "text",

                    variable: null,

                    text: "বিস্তারিত কমেন্টে",

                    x: 375,

                    y: 1065,

                    width: 590,

                    height: 100,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 30,

                    radius: 18,
                },
            ],
        },
    },
    {
        key: "blue-news-card",

        name: "Blue News Card",

        description:
            "Clean blue social card with large news image, title and CTA.",

        document: {
            canvas: {
                width: 1200,
                height: 1260,
            },

            background: {
                type: "color",
                color: "#2563eb",
                image: null,
            },

            elements: [
                {
                    id: "blue-category",

                    type: "category",

                    variable: "category",

                    text: "{category}",

                    x: 60,
                    y: 40,
                    width: 260,
                    height: 100,

                    color: "#2563eb",

                    background: "#ffffff",

                    fontSize: 48,

                    radius: 18,
                },

                {
                    id: "blue-logo",

                    type: "logo",

                    variable: "logo",

                    text: "{logo}",

                    x: 925,
                    y: 58,

                    width: 260,
                    height: 100,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 26,

                    radius: 18,
                },

                

                {
                    id: "blue-featured-image",

                    type: "image",

                    variable: "featured_image",

                    text: "{featured_image}",

                    x: 25,
                    y: 198,
                    width: 1150,
                    height: 750,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 26,

                    radius: 18,

                    imageSource: "news",

                    imageUrl: null,
                },

                {
                    id: "blue-published-date",

                    type: "text",

                    variable: "published_at",

                    text: "{published_at}",

                    x: 95,
                    y: 255,
                    width: 300,
                    height: 60,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 38,

                    radius: 18,
                },

                {
                    id: "blue-title",

                    type: "title",

                    variable: "title",

                    text: "{title}",

                    x: 175,
                    y: 900,
                    width: 850,
                    height: 105,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 30,

                    radius: 18,
                },

                {
                    id: "blue-cta",

                    type: "text",

                    variable: null,

                    text: "বিস্তারিত জানতে কমেন্ট দেখুন",

                    x: 300,
                    y: 1065,
                    width: 600,
                    height: 100,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 30,

                    radius: 18,
                },
            ],
        },
    },
    {
        key: "green-news-card",

        name: "Green News Card",

        description:
            "Fresh green social card with large news image, title and CTA.",

        document: {
            canvas: {
                width: 1200,
                height: 1260,
            },

            background: {
                type: "color",
                color: "#059669",
                image: null,
            },

            elements: [
                {
                    id: "green-category",

                    type: "category",

                    variable: "category",

                    text: "{category}",

                    x: 60,
                    y: 40,
                    width: 260,
                    height: 100,

                    color: "#059669",

                    background: "#ffffff",

                    fontSize: 48,

                    radius: 18,
                },

                {
                    id: "green-logo",

                    type: "logo",

                    variable: "logo",

                    text: "{logo}",

                    x: 925,
                    y: 58,

                    width: 260,
                    height: 100,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 26,

                    radius: 18,
                },

                

                {
                    id: "green-featured-image",

                    type: "image",

                    variable: "featured_image",

                    text: "{featured_image}",

                    x: 25,
                    y: 198,
                    width: 1150,
                    height: 750,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 26,

                    radius: 18,

                    imageSource: "news",

                    imageUrl: null,
                },

                {
                    id: "green-published-date",

                    type: "text",

                    variable: "published_at",

                    text: "{published_at}",

                    x: 95,
                    y: 255,
                    width: 300,
                    height: 60,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 38,

                    radius: 18,
                },

                {
                    id: "green-title",

                    type: "title",

                    variable: "title",

                    text: "{title}",

                    x: 175,
                    y: 900,
                    width: 850,
                    height: 105,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 38,

                    radius: 18,
                },

                {
                    id: "green-cta",

                    type: "text",

                    variable: null,

                    text: "বিস্তারিত জানতে কমেন্ট দেখুন",

                    x: 300,
                    y: 1065,
                    width: 600,
                    height: 100,

                    color: "#111827",

                    background: "#ffffff",

                    fontSize: 30,

                    radius: 18,
                },
            ],
        },
    },

];

export function getSocialCardPreset(
    key: string
): SocialCardPreset | null {
    return (
        SOCIAL_CARD_PRESETS.find(
            (preset) =>
                preset.key === key
        ) ?? null
    );
}