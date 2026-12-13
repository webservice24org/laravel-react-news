import {
    FileImage,
    Image as ImageIcon,
    HardDrive,
    FileType,
} from "lucide-react";

import type { ImageMetadata } from "./type";

interface Props {
    metadata: ImageMetadata | null;
}

export default function ImageInfo({
    metadata,
}: Props) {
    if (!metadata) return null;

    const formatSize = (bytes: number) => {
        if (bytes < 1024) return `${bytes} B`;

        if (bytes < 1024 * 1024) {
            return `${(bytes / 1024).toFixed(1)} KB`;
        }

        return `${(bytes / 1024 / 1024).toFixed(2)} MB`;
    };

    return (
        <div className="rounded-lg border bg-muted/40 p-4">

            <div className="grid grid-cols-2 gap-4 text-sm">

                <div className="flex items-center gap-2">
                    <FileImage className="h-4 w-4 text-muted-foreground" />

                    <span className="truncate">
                        {metadata.filename}
                    </span>
                </div>

                <div className="flex items-center gap-2">
                    <ImageIcon className="h-4 w-4 text-muted-foreground" />

                    <span>
                        {metadata.width} × {metadata.height}px
                    </span>
                </div>

                <div className="flex items-center gap-2">
                    <HardDrive className="h-4 w-4 text-muted-foreground" />

                    <span>
                        {formatSize(metadata.size)}
                    </span>
                </div>

                <div className="flex items-center gap-2">
                    <FileType className="h-4 w-4 text-muted-foreground" />

                    <span className="uppercase">
                        {metadata.type.replace("image/", "")}
                    </span>
                </div>

            </div>

        </div>
    );
}