import { useEffect, useState } from "react";

import Dropzone from "./Dropzone";
import useImageMetadata from "./hooks/useImageMetadata";
import ImageInfo from "./ImageInfo";
import ImagePreview from "./ImagePreview";


interface Props {

    value: File | null;

    existingImage?: string | null;

    onChange: (file: File | null) => void;

}

export default function MediaUploader({

    value,

    existingImage,

    onChange,

}: Props) {

    const [preview, setPreview] =
        useState<string | null>(

            existingImage
                ? `/storage/${existingImage}`
                : null

        );

    const metadata =
        useImageMetadata(value);

    useEffect(() => {

        if (!value) {

            setPreview(

                existingImage
                    ? `/storage/${existingImage}`
                    : null

            );

            return;

        }

        const url =
            URL.createObjectURL(value);

        setPreview(url);

        return () =>
            URL.revokeObjectURL(url);

    }, [value, existingImage]);

    return (

        <div className="space-y-5">

            <ImagePreview

                src={preview}

                onRemove={() => {

                    onChange(null);

                    setPreview(null);

                }}

            />

            <ImageInfo

                metadata={metadata}

            />

            <Dropzone

                onFileSelect={(file) =>

                    onChange(file)

                }

            />

        </div>

    );

}