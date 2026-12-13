import { TemplateElement } from "./types";

export interface CanvasSettings {

    width: number;

    height: number;

}

export interface BackgroundSettings {

    type: "color" | "image";

    color: string;

    image: string | null;

}

export interface EditorDocument {

    canvas: CanvasSettings;

    background: BackgroundSettings;

    elements: TemplateElement[];

}

export const DEFAULT_DOCUMENT: EditorDocument = {

    canvas: {

        width: 1200,

        height: 630,

    },

    background: {

        type: "color",

        color: "#ffffff",

        image: null,

    },

    elements: [],

};