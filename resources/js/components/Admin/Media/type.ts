export interface ImageMetadata {
    filename: string;
    width: number;
    height: number;
    size: number;
    type: string;
}

export interface CropData {
    x: number;
    y: number;
    width: number;
    height: number;
}

export interface MediaUploaderValue {
    file: File | null;
    metadata: ImageMetadata | null;
    preview: string | null;
}