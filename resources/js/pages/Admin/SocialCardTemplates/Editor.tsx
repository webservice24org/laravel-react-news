import AppLayout from "@/layouts/app-layout";

import EditorWorkspace from "./Components/EditorWorkspace";
import {
    SocialCardTemplate,
    EditorMode,
    PreviewData,
    LogoData,
} from "./core/types";

interface PreviewNews {
    id: number;

    news_title: string;

    news_thumbnail: string | null;

    published_at: string;

    categories: {
        id: number;
        name: string;
    }[];
}


interface EditorPageProps {
    template: SocialCardTemplate;

    previewNews?: PreviewNews[];

    previewLogo?: LogoData | null;

    mode?: EditorMode;

    news?: PreviewNews | null;

    previewData?: PreviewData | null;
    presetKey?: string | null;
}

export default function Editor({
    template,
    previewNews = [],
    previewLogo = null,
    mode = "template",
    news = null,
    previewData = null,
    presetKey = null,
}: EditorPageProps) {
    return (
        <AppLayout>
            <EditorWorkspace
            template={template}
            previewNews={previewNews}
            previewLogo={previewLogo}
            mode={mode}
            news={news}
            previewData={previewData}
            presetKey={presetKey}
        />
        </AppLayout>
    );
}