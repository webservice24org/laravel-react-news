import { TemplateElement } from "../core/types";
import { PreviewData } from "../core/types";

interface ElementProps {
    element: TemplateElement;
    previewData?: PreviewData;
}

export default function WebsiteElement({ element, previewData }: ElementProps) {
    return (
        <span className="text-sm font-semibold">
            {element.text || previewData?.website || "www.example.com"}
        </span>
    );
}