import { getPreviewValue } from "../core/getPreviewValue";
import {
    PreviewData,
    TemplateElement,
} from "../core/types";
interface CategoryElementRendererProps {
    element: TemplateElement;
    previewData?: PreviewData;
}

export default function CategoryElementRenderer({
    element,
    previewData,
}: CategoryElementRendererProps) {
    const category = getPreviewValue(
        element,
        previewData
    );

    return (
        <div
            className="h-full w-full"
            style={{
                display: "flex",
                alignItems: "center",
                justifyContent: "center",

                color:
                    element.color ||
                    "#000000",

                backgroundColor:
                    element.background ||
                    "transparent",

                fontSize:
                    element.fontSize > 0
                        ? `${element.fontSize}px`
                        : undefined,

                borderRadius:
                    element.radius > 0
                        ? `${element.radius}px`
                        : undefined,

                textAlign: "center",

                whiteSpace:
                    "pre-wrap",

                wordBreak:
                    "break-word",

                overflow: "hidden",

                boxSizing:
                    "border-box",

                lineHeight: 1.2,
            }}
        >
            {category}
        </div>
    );
}