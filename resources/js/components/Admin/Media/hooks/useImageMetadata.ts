import { useEffect, useState } from "react";

import type { ImageMetadata } from "../type";

export default function useImageMetadata(
    file: File | null
) {
    const [metadata, setMetadata] =
        useState<ImageMetadata | null>(null);

    useEffect(() => {

        if (!file) {

            setMetadata(null);

            return;

        }

        const image = new Image();

        const objectUrl =
            URL.createObjectURL(file);

        image.onload = () => {

            setMetadata({

                filename: file.name,

                width: image.width,

                height: image.height,

                size: file.size,

                type: file.type,

            });

            URL.revokeObjectURL(objectUrl);

        };

        image.src = objectUrl;

    }, [file]);

    return metadata;
}