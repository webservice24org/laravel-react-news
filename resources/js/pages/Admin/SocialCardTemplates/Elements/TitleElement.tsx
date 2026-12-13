import { TemplateElement } from "../core/types";
import { PreviewData } from "../core/types";

interface ElementProps {
    element: TemplateElement;
    previewData?: PreviewData;
}

export default function TitleElement({ element, previewData }: ElementProps) {
    return (
        <div
            className="w-full px-3 text-center font-bold leading-tight wrap-break-words"
            style={{
                fontSize: `${element.fontSize}px`,
            }}
        >
            {element.text || previewData?.title || "{title}"}
        </div>
    );
}