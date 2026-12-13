import { TemplateElement } from "../core/types";

interface ElementProps {
    element: TemplateElement;
}

export default function TextElement({ element }: ElementProps) {
    return (
        <div
            className="w-full px-2 text-center wrap-break-words"
            style={{
                fontSize: `${element.fontSize}px`,
            }}
        >
            {element.text || "Text"}
        </div>
    );
}