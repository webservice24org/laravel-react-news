import { getPreviewValue } from "../core/getPreviewValue";
import {
    PreviewData,
    TemplateElement,
} from "../core/types";
interface ImageElementRendererProps {
    element: TemplateElement;
    previewData?: PreviewData;
}

export default function ImageElementRenderer({
    element,
    previewData,
}: ImageElementRendererProps) {
    const imageSource = getPreviewValue(
        element,
        previewData
    );

    if (!imageSource) {
        return null;
    }

    return (
        <img
            src={imageSource}
            alt=""
            draggable={false}
            className="block h-full w-full"
            style={{
                objectFit: "cover",

                objectPosition: "center",

                display: "block",

                borderRadius:
                    element.borderRadius ||
                    (element.radius > 0
                        ? `${element.radius}px`
                        : undefined),
            }}
        />
    );
}