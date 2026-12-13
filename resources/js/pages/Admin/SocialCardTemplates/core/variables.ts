import { SmartVariable } from "./types";

export const SMART_VARIABLES = [

    {
        key: "title",
        label: "News Title",
    },

    {
        key: "category",
        label: "Category",
    },

    {
        key: "published_at",
        label: "Published Date",
    },

    {
        key: "website",
        label: "Website",
    },

    {
        key: "logo",
        label: "Website Logo",
    },

    {
        key: "featured_image",
        label: "Featured Image",
    },

];

export const ELEMENT_DEFAULTS = {

    title: {
        variable: "title",
        text: "{title}",
    },

    category: {
        variable: "category",
        text: "{category}",
    },

    logo: {
        variable: "logo",
        text: "LOGO",
    },

    image: {
        variable: "featured_image",
        text: "IMAGE",
    },

    rectangle: {
        variable: null,
        text: "",
    },

    text: {
        variable: null,
        text: "Text",
    },

};