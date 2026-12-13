import { getPreviewValue } from "../core/getPreviewValue";
import {
    PreviewData,
    TemplateElement,
} from "../core/types";
interface WebsiteElementRendererProps {
    element: TemplateElement;
    previewData?: PreviewData;
}

export default function WebsiteElementRenderer({
    element,
    previewData,
}: WebsiteElementRendererProps) {
    const website = getPreviewValue(
        element,
        previewData
    );

    if (!website) {
        return null;
    }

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
                    "nowrap",

                overflow: "hidden",

                textOverflow:
                    "ellipsis",

                boxSizing:
                    "border-box",

                lineHeight: 1.2,
            }}
        >
            {website}
        </div>
    );
}