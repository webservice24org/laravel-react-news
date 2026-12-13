import { EditorProvider } from "../context/EditorContext";
import {
    SocialCardTemplate,
    EditorMode,
    PreviewData,
    LogoData,
    
} from "../core/types";

import Canvas from "./Canvas";
import EditorDialogs from "./Dialogs/EditorDialogs";
import LayerPanel from "./LayerPanel";
import PropertiesPanel from "./PropertiesPanel";
import Toolbar from "./Toolbar";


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

interface EditorWorkspaceProps {
    template?: SocialCardTemplate | null;

    previewNews: PreviewNews[];

    previewLogo?: LogoData | null;

    mode?: EditorMode;

    news?: PreviewNews | null;

    previewData?: PreviewData | null;
    presetKey?: string | null;
}

export default function EditorWorkspace({
    template = null,
    previewNews,
    previewLogo = null,
    mode = "template",
    news = null,
    previewData = null,
    presetKey = null,
}: EditorWorkspaceProps) {
    return (
        <EditorProvider
            key={`${template?.id ?? "new"}-${mode}-${news?.id ?? "template"}-${presetKey ?? "none"}`}
            template={template}
            previewNews={previewNews}
            previewLogo={previewLogo}
            mode={mode}
            news={news}
            previewData={previewData}
            presetKey={presetKey}
        >
            <div className="flex h-full min-h-screen overflow-hidden bg-background">

                {/* Left Toolbar */}
                <aside className="w-64 border-r bg-card">
                    <Toolbar />
                </aside>

                {/* Canvas */}
                <main className="flex min-w-0 flex-1 flex-col">
                    <Canvas />
                </main>

                {/* Right Sidebar */}
                <aside className="flex w-80 flex-col divide-y border-l bg-card">
                    <LayerPanel />
                    <PropertiesPanel />
                </aside>

            </div>

            <EditorDialogs />
        </EditorProvider>
    );
}
