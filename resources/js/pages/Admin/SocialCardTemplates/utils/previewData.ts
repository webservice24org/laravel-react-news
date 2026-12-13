import { PreviewData, LogoData } from "../core/types";

interface PreviewCategory {
    id: number;
    name: string;
}

interface PreviewNews {
    id: number;
    news_title: string;
    news_thumbnail: string | null;
    published_at: string;
    categories: PreviewCategory[];
}

interface PreviewLogo {
    type?: string;
    path?: string | null;
    url?: string | null;
    alt?: string | null;
}


function getThumbnailUrl(
    thumbnail: string | null
): string {
    if (!thumbnail) {
        return "";
    }

    if (
        thumbnail.startsWith("http://") ||
        thumbnail.startsWith("https://") ||
        thumbnail.startsWith("/")
    ) {
        return thumbnail;
    }

    return `/storage/${thumbnail}`;
}


function getWebsiteUrl(): string {
    const configuredUrl =
        import.meta.env.VITE_APP_URL;

    if (configuredUrl) {
        return configuredUrl.replace(
            /\/$/,
            ""
        );
    }

    return window.location.origin;
}


export function formatPublishedDate(
    date: string
): string {
    if (!date) {
        return "";
    }

    const parsedDate =
        new Date(date);

    if (
        Number.isNaN(
            parsedDate.getTime()
        )
    ) {
        return date;
    }

    return new Intl.DateTimeFormat(
        "en-US",
        {
            year: "numeric",
            month: "short",
            day: "numeric",
        }
    ).format(parsedDate);
}


export function mapNewsToPreviewData(
    news: PreviewNews,
    previewLogo?: PreviewLogo | string | null
): PreviewData {

    const logo: string | LogoData | null =
        typeof previewLogo === "string"
            ? previewLogo
            : previewLogo
                ? {
                    type:
                        previewLogo.type,

                    path:
                        previewLogo.path ??
                        undefined,

                    url:
                        previewLogo.url ??
                        undefined,

                    alt:
                        previewLogo.alt ??
                        null,
                }
                : null;


    return {
        title:
            news.news_title,

        category:
            news.categories
                ?.map(
                    (category) =>
                        category.name
                )
                .join(", ") ?? "",

        published_at:
            formatPublishedDate(
                news.published_at
            ),

        website:
            getWebsiteUrl(),

        logo,

        featured_image:
            getThumbnailUrl(
                news.news_thumbnail
            ),
    };
}