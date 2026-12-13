import {
    DEFAULT_X,
    DEFAULT_Y,
    DEFAULT_WIDTH,
    DEFAULT_HEIGHT,
    DEFAULT_FONT_SIZE,
    DEFAULT_RADIUS,
    DEFAULT_BACKGROUND,
    DEFAULT_TEXT_COLOR,
} from "./constants";
import { TemplateElement } from "./types";
import { ELEMENT_DEFAULTS } from "./variables";

export function createElement(
    type: string
): TemplateElement {

    const preset =
        ELEMENT_DEFAULTS[
            type as keyof typeof ELEMENT_DEFAULTS
        ] ?? ELEMENT_DEFAULTS.text;

    return {

        id: Date.now(),

        type,

        variable: preset.variable,

        text: preset.text,

        x: DEFAULT_X,

        y: DEFAULT_Y,

        width: DEFAULT_WIDTH,

        height: DEFAULT_HEIGHT,

        color: DEFAULT_TEXT_COLOR,

        background: DEFAULT_BACKGROUND,

        fontSize: DEFAULT_FONT_SIZE,

        radius: DEFAULT_RADIUS,

        ...(type === "image"
        ? {
            imageSource: "news" as const,
            imageUrl: null,
        }
        : {}),

    };

}