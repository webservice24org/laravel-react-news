import { EditorDocument } from "../core/document";
import { PreviewData } from "../core/types";

import ElementRenderer from "./ElementRenderer";

interface SocialCardRendererProps {
    document: EditorDocument;
    previewData?: PreviewData;
}

export default function SocialCardRenderer({
    document,
    previewData,
}: SocialCardRendererProps) {
    const {
        canvas,
        background,
        elements,
    } = document;

    return (
        <div
            className="relative overflow-hidden"
            style={{
                width: `${canvas.width}px`,
                height: `${canvas.height}px`,

                backgroundColor:
                    background.type === "color"
                        ? background.color ||
                          "#ffffff"
                        : undefined,

                backgroundImage:
                    background.type === "image" &&
                    background.image
                        ? `url("${background.image}")`
                        : undefined,

                backgroundSize: "cover",

                backgroundPosition: "center",

                backgroundRepeat: "no-repeat",
            }}
        >
            {elements.map((element) => (
                <div
                    key={element.id}
                    className="absolute overflow-hidden"
                    style={{
                        left: `${Number(element.x) || 0}px`,
                        top: `${Number(element.y) || 0}px`,
                        width: `${Number(element.width) || 0}px`,
                        height: `${Number(element.height) || 0}px`,

                        /*
                         * TemplateElement currently does not
                         * have a zIndex property.
                         *
                         * Element order in the document
                         * determines stacking order.
                         */
                        boxSizing: "border-box",
                    }}
                >
                    <ElementRenderer
                        element={element}
                        previewData={previewData}
                    />
                </div>
            ))}
        </div>
    );
}