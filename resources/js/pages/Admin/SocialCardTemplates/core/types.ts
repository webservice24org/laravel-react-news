export interface TemplateElement {

    id: number | string;
    type: string;
    variable: string | null;
    text: string;
    x: number;
    y: number;
    width: number;
    height: number;
    color: string;
    background: string;
    fontSize: number;
    radius: number;
    borderRadius?: string;
    textAlign?: 'left' | 'center' | 'right';
    fontWeight?: number;

    imageSource?: "news" | "custom";
    imageUrl?: string | null;   

}

export interface LogoData {
    type?: string;
    path?: string;
    url?: string;
    alt?: string | null;
}

export interface PreviewLogo {
    type: string;

    path?: string | null;

    url?: string | null;

    alt?: string | null;
}


export interface PreviewData {
    title: string;
    category: string;
    published_at: string;
    website: string;
    logo?: string | LogoData | null;
    featured_image: string;
    [key: string]: any;
}

export interface SmartVariable {

    key: string;
    label: string;

}

export interface SocialCardTemplate {
    id: number;
    name: string;
    slug: string;
    width: number;
    height: number;
    background_type: string;
    background_color: string | null;
    background_image: string | null;
    template_json: unknown;
    status: boolean;
}

export type EditorMode =
    | "template"
    | "news";