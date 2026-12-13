import { UploadCloud } from "lucide-react";
import { useCallback } from "react";
import { useDropzone } from "react-dropzone";

interface DropzoneProps {
    onFileSelect: (file: File) => void;
    accept?: Record<string, string[]>;
    disabled?: boolean;
}

export default function Dropzone({
    onFileSelect,
    accept = {
        "image/*": [".jpg", ".jpeg", ".png", ".webp"],
    },
    disabled = false,
}: DropzoneProps) {
    const onDrop = useCallback(
        (acceptedFiles: File[]) => {
            if (acceptedFiles.length) {
                onFileSelect(acceptedFiles[0]);
            }
        },
        [onFileSelect]
    );

    const {
        getRootProps,
        getInputProps,
        isDragActive,
    } = useDropzone({
        onDrop,
        accept,
        disabled,
        multiple: false,
    });

    return (
        <div
            {...getRootProps()}
            className={`
                cursor-pointer
                rounded-xl
                border-2
                border-dashed
                p-10
                transition-all
                duration-200

                ${
                    isDragActive
                        ? "border-red-500 bg-red-50"
                        : "border-gray-300 hover:border-red-500 hover:bg-gray-50"
                }
            `}
        >
            <input {...getInputProps()} />

            <div className="flex flex-col items-center gap-4">

                <UploadCloud
                    className="h-12 w-12 text-gray-400"
                />

                <div className="text-center">

                    <p className="font-semibold">

                        Drag & Drop image here

                    </p>

                    <p className="mt-1 text-sm text-gray-500">

                        or click to browse

                    </p>

                    <p className="mt-3 text-xs text-gray-400">

                        JPG • PNG • WEBP

                    </p>

                </div>

            </div>
        </div>
    );
}