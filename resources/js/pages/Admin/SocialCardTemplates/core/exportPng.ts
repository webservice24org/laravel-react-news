import { domToPng } from "modern-screenshot";

interface ExportPngOptions {
    filename?: string;
    pixelRatio?: number;
}

function sanitizeFilename(
    filename: string
): string {
    const withoutExtension =
        filename.replace(
            /\.png$/i,
            ""
        );

    const sanitized =
        withoutExtension
            .trim()
            .replace(
                /[<>:"/\\|?*\x00-\x1F]/g,
                "-"
            )
            .replace(
                /\s+/g,
                "-"
            )
            .replace(
                /-+/g,
                "-"
            );

    return (
        sanitized ||
        "social-card"
    );
}

export async function exportElementToPng(
    element: HTMLElement,
    options: ExportPngOptions = {}
): Promise<void> {
    const {
        filename = "social-card",
        pixelRatio = 1,
    } = options;

    if (!element) {
        throw new Error(
            "Export element was not found."
        );
    }

    const width =
        element.offsetWidth;

    const height =
        element.offsetHeight;

    if (
        width <= 0 ||
        height <= 0
    ) {
        throw new Error(
            "Export element has invalid dimensions."
        );
    }

    const dataUrl =
        await domToPng(element, {
            width,
            height,
            scale: pixelRatio,

            style: {
                width: `${width}px`,
                height: `${height}px`,
                margin: "0",
                transform: "none",
            },
        });

    const link =
        document.createElement("a");

    const safeFilename =
        sanitizeFilename(
            filename
        );

    link.download =
        `${safeFilename}.png`;

    link.href = dataUrl;

    document.body.appendChild(link);

    link.click();

    document.body.removeChild(link);
}