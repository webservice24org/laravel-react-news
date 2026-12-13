declare function route(
    name: string,
    params?: any
): string;
import { router } from "@inertiajs/react";
import { ImageIcon } from "lucide-react";

import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";


interface SocialCardNews {
    id: number;
    news_title: string;
}

interface SocialCardPresetDialogProps {
    open: boolean;
    news: SocialCardNews | null;
    onOpenChange: (open: boolean) => void;
}

interface PresetOption {
    key: string;
    name: string;
    description: string;
    className: string;
    labelClassName: string;
}

const PRESETS: PresetOption[] = [
    {
        key: "red-news-card",
        name: "Red News Card",
        description: "Red breaking-news style",
        className: "bg-red-600",
        labelClassName: "text-red-600",
    },

    {
        key: "blue-news-card",
        name: "Blue News Card",
        description: "Clean blue news style",
        className: "bg-blue-600",
        labelClassName: "text-blue-600",
    },

    {
        key: "green-news-card",
        name: "Green News Card",
        description: "Fresh green news style",
        className: "bg-emerald-600",
        labelClassName: "text-emerald-600",
    },
];

export default function SocialCardPresetDialog({
    open,
    news,
    onOpenChange,
}: SocialCardPresetDialogProps) {
    const handleSelectPreset = (
        presetKey: string
    ) => {
        if (!news) {
            return;
        }

        onOpenChange(false);

        router.visit(
            route(
                "admin.news-posts.social-card.create",
                {
                    news_post: news.id,
                    preset: presetKey,
                }
            )
        );
    };

    return (
        <Dialog
            open={open}
            onOpenChange={onOpenChange}
        >
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        Choose Social Card Format
                    </DialogTitle>

                    <DialogDescription>
                        Select a ready-made design for this
                        news post.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    {PRESETS.map((preset) => (
                        <button
                            key={preset.key}
                            type="button"
                            onClick={() =>
                                handleSelectPreset(
                                    preset.key
                                )
                            }
                            className="group overflow-hidden rounded-lg border text-left transition hover:-translate-y-0.5 hover:shadow-lg"
                        >
                            {/* Preview */}
                            <div
                                className={`h-28 p-4 ${preset.className}`}
                            >
                                <div
                                    className={`rounded bg-white px-3 py-2 text-sm font-bold ${preset.labelClassName}`}
                                >
                                    NEWS
                                </div>

                                <div className="mt-4 h-3 w-3/4 rounded bg-white/90" />

                                <div className="mt-2 h-3 w-1/2 rounded bg-white/70" />
                            </div>

                            {/* Information */}
                            <div className="p-3">
                                <div className="font-semibold">
                                    {preset.name}
                                </div>

                                <div className="text-xs text-muted-foreground">
                                    {preset.description}
                                </div>
                            </div>
                        </button>
                    ))}
                </div>
            </DialogContent>
        </Dialog>
    );
}