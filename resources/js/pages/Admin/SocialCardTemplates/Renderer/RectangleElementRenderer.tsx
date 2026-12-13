import { TemplateElement } from "../core/types";

interface RectangleElementRendererProps {
    element: TemplateElement;
}

export default function RectangleElementRenderer({
    element,
}: RectangleElementRendererProps) {
    return (
        <div
            className="h-full w-full"
            style={{
                backgroundColor:
                    element.background ||
                    "transparent",

                borderRadius:
                    element.radius > 0
                        ? `${element.radius}px`
                        : undefined,

                boxSizing:
                    "border-box",
            }}
        />
    );
}