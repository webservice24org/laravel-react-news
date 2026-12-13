import { TemplateElement } from "../core/types";
import { PreviewData } from "../core/types";

interface ElementProps {
    element: TemplateElement;
    previewData?: PreviewData;
}

export default function CategoryElement({ element, previewData }: ElementProps) {
    return (
        <span className="rounded bg-red-600 px-3 py-1 text-sm font-semibold text-white">
            {element.text || previewData?.category || "Category"}
        </span>
    );
}