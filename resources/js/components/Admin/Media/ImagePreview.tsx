import { ImageIcon, X } from "lucide-react";

import { Button } from "@/components/ui/button";

interface ImagePreviewProps {
    src?: string | null;
    alt?: string;
    onRemove?: () => void;
    height?: number;
}

export default function ImagePreview({
    src,
    alt = "Preview",
    onRemove,
    height = 220,
}: ImagePreviewProps) {
    if (!src) {
        return (
            <div
                className="flex w-full items-center justify-center rounded-lg border border-dashed bg-muted text-muted-foreground"
                style={{ height }}
            >
                <div className="flex flex-col items-center gap-2">
                    <ImageIcon className="h-10 w-10 opacity-50" />
                    <span className="text-sm">
                        No image selected
                    </span>
                </div>
            </div>
        );
    }

    return (
        <div className="relative overflow-hidden rounded-lg border bg-background">
            <img
                src={src}
                alt={alt}
                className="w-full object-cover"
                style={{ height }}
            />

            {onRemove && (
                <Button
                    type="button"
                    size="icon"
                    variant="destructive"
                    className="absolute right-2 top-2 h-8 w-8 rounded-full"
                    onClick={onRemove}
                >
                    <X className="h-4 w-4" />
                </Button>
            )}
        </div>
    );
}