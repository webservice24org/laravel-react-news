import {
    PreviewData,
    TemplateElement,
} from "../core/types";

interface LogoElementRendererProps {
    element: TemplateElement;
    previewData?: PreviewData;
}

export default function LogoElementRenderer({
    element,
    previewData,
}: LogoElementRendererProps) {
    const logo = previewData?.logo;

    const logoSource =
        typeof logo === "string"
            ? logo
            : logo?.url || "";

    const logoAlt =
        typeof logo === "object" &&
        logo?.alt
            ? logo.alt
            : "Logo";

    if (!logoSource) {
        return null;
    }

    return (
        <img
            src={logoSource}
            alt={logoAlt}
            draggable={false}
            className="block h-full w-full"
            style={{
                objectFit: "contain",
                objectPosition: "center",
                borderRadius:
                    element.radius > 0
                        ? `${element.radius}px`
                        : undefined,
            }}
        />
    );
}