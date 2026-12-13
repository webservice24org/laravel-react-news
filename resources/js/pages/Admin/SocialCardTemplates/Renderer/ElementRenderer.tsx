import {
    PreviewData,
    TemplateElement,
} from "../core/types";

import CategoryElementRenderer from "./CategoryElementRenderer";
import ImageElementRenderer from "./ImageElementRenderer";
import LogoElementRenderer from "./LogoElementRenderer";
import RectangleElementRenderer from "./RectangleElementRenderer";
import TextElementRenderer from "./TextElementRenderer";
import TitleElementRenderer from "./TitleElementRenderer";
import WebsiteElementRenderer from "./WebsiteElementRenderer";

interface ElementRendererProps {
    element: TemplateElement;
    previewData?: PreviewData;
}

export default function ElementRenderer({
    element,
    previewData,
}: ElementRendererProps) {
    switch (element.type) {
        case "logo":
            return (
                <LogoElementRenderer
                    element={element}
                    previewData={previewData}
                />
            );

        case "title":
            return (
                <TitleElementRenderer
                    element={element}
                    previewData={previewData}
                />
            );

        case "category":
            return (
                <CategoryElementRenderer
                    element={element}
                    previewData={previewData}
                />
            );

        case "website":
            return (
                <WebsiteElementRenderer
                    element={element}
                    previewData={previewData}
                />
            );

        case "image":
            return (
                <ImageElementRenderer
                    element={element}
                    previewData={previewData}
                />
            );

        case "rectangle":
            return (
                <RectangleElementRenderer
                    element={element}
                />
            );

        case "text":
        default:
            return (
                <TextElementRenderer
                    element={element}
                    previewData={previewData}
                />
            );
    }
}