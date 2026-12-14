import { Head, Link } from "@inertiajs/react";
import { Download, LoaderCircle } from "lucide-react";
import { useCallback, useEffect, useRef, useState } from "react";

import { Button } from "@/components/ui/button";
import AppLayout from "@/layouts/app-layout";

import { EditorDocument } from "./core/document";
import { exportElementToPng } from "./core/exportPng";
import { PreviewData } from "./core/types";
import SocialCardRenderer from "./Renderer/SocialCardRenderer";

declare function route(name: string, params?: any): string;

interface News {
    id: number;
    news_title: string;
    slug: string | null;
}

interface Template {
    id: number;
    name: string;
    width: number;
    height: number;
    background_image: string | null;
    template_json: EditorDocument;
}

interface Props {
    news: News;
    template: Template;
    previewData: PreviewData;
}

export default function DownloadSocialCard({ news, template, previewData }: Props) {
    const canvasRef = useRef<HTMLDivElement | null>(null);
    const previewFrameRef = useRef<HTMLDivElement | null>(null);
    const autoDownloadStarted = useRef(false);
    const [scale, setScale] = useState(0.45);
    const [isDownloading, setIsDownloading] = useState(false);
    const [message, setMessage] = useState("Preparing your social card…");

    const cardDocument = template.template_json;

    const download = useCallback(async () => {
        const canvas = canvasRef.current;
        if (!canvas || isDownloading) return;

        setIsDownloading(true);
        setMessage("Preparing your social card…");

        try {
            await window.document.fonts?.ready;

            const imageElements = Array.from(canvas.querySelectorAll("img"));
            await Promise.all(
                imageElements.map((image) =>
                    image.decode().catch(() => undefined)
                )
            );

            if (cardDocument.background.image) {
                await new Promise<void>((resolve, reject) => {
                    const background = new Image();
                    background.onload = () => resolve();
                    background.onerror = () =>
                        reject(new Error("The saved design image could not be loaded."));
                    background.src = cardDocument.background.image as string;
                });
            }

            const sitePrefix =
                window.location.hostname
                    .replace(/^www\./i, "")
                    .split(".")[0] || "news";

            await exportElementToPng(canvas, {
                filename: sitePrefix + "-" + (news.slug || news.id) + "-social-card",
                pixelRatio: 1,
            });
            setMessage("Your social card has been downloaded.");
        } catch {
            setMessage(
                "The preview is ready. Select Download PNG to try the export again."
            );
        } finally {
            setIsDownloading(false);
        }
    }, [cardDocument, isDownloading, news.id, news.slug]);

    useEffect(() => {
        const frame = previewFrameRef.current;
        if (!frame) return;

        const updateScale = () => {
            const availableWidth = Math.min(540, window.innerWidth - 48);
            setScale(Math.max(0.2, availableWidth / template.width));
        };

        updateScale();
        const observer = new ResizeObserver(updateScale);
        observer.observe(frame);
        window.addEventListener("resize", updateScale);

        return () => {
            observer.disconnect();
            window.removeEventListener("resize", updateScale);
        };
    }, [template.width]);

    useEffect(() => {
        if (autoDownloadStarted.current) return;
        autoDownloadStarted.current = true;

        const timer = window.setTimeout(() => {
            void download();
        }, 350);

        return () => window.clearTimeout(timer);
    }, [download]);

    return (
        <AppLayout>
            <Head title={"Download Social Card — " + news.news_title} />
            <div className="mx-auto max-w-5xl space-y-6 p-4 md:p-8">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold">Download Social Card</h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {news.news_title}
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Link href={route("admin.news-posts.index")}>
                            <Button variant="outline">Back to News Posts</Button>
                        </Link>
                        <Button onClick={() => void download()} disabled={isDownloading}>
                            {isDownloading ? (
                                <LoaderCircle className="mr-2 h-4 w-4 animate-spin" />
                            ) : (
                                <Download className="mr-2 h-4 w-4" />
                            )}
                            Download PNG
                        </Button>
                    </div>
                </div>

                <div className="flex justify-center rounded-xl border bg-muted/30 p-4 md:p-8">
                    <div
                        ref={previewFrameRef}
                        className="relative"
                        style={{
                            width: template.width * scale,
                            height: template.height * scale,
                            maxWidth: "100%",
                        }}
                    >
                        <div
                            ref={canvasRef}
                            className="absolute left-0 top-0 overflow-hidden shadow-xl"
                            style={{
                                width: template.width,
                                height: template.height,
                                transform: "scale(" + scale + ")",
                                transformOrigin: "top left",
                            }}
                        >
                            <SocialCardRenderer
                                document={cardDocument}
                                previewData={previewData}
                            />
                        </div>
                    </div>
                </div>

                <p className="text-center text-sm text-muted-foreground" aria-live="polite">
                    {message}
                </p>
            </div>
        </AppLayout>
    );
}
