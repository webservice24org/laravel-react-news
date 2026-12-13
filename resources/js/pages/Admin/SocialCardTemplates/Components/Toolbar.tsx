import {
  Undo2,
  Redo2,
  AlignStartVertical,
  AlignCenterVertical,
  AlignEndVertical,
  AlignStartHorizontal,
  AlignCenterHorizontal,
  AlignEndHorizontal,
  AlignHorizontalSpaceBetween,
  AlignVerticalSpaceBetween,
  Type,
  Image as ImageIcon,
  Square,
  Globe,
  Sparkles,
  Badge,
  Save,
  FolderOpen,
  Copy,
  Upload,
  Trash2,
  Download,
} from "lucide-react";

import { Button } from "@/components/ui/button";

import { useEditor } from "../context/useEditor";
import { AlignType } from "../utils/align";



const TOOLS = [
  { label: "Logo", type: "logo", icon: Sparkles },
  { label: "Title", type: "title", icon: Type },
  { label: "Category", type: "category", icon: Badge },
  { label: "Image", type: "image", icon: ImageIcon },
  { label: "Website", type: "website", icon: Globe },
  { label: "Rectangle", type: "rectangle", icon: Square },
  { label: "Text", type: "text", icon: Type },
];

const ALIGNMENT_ACTIONS: { type: AlignType; title: string; icon: React.ElementType }[] = [
  { type: "left", title: "Align Left", icon: AlignStartVertical },
  { type: "center", title: "Align Center", icon: AlignCenterVertical },
  { type: "right", title: "Align Right", icon: AlignEndVertical },
  { type: "top", title: "Align Top", icon: AlignStartHorizontal },
  { type: "middle", title: "Align Middle", icon: AlignCenterHorizontal },
  { type: "bottom", title: "Align Bottom", icon: AlignEndHorizontal },
];

export default function Toolbar() {
  const {
    addElement,
    undo,
    redo,
    canUndo,
    canRedo,
    align: handleAlign,
    selected,
    templateId,
    openSaveDialog,
    duplicateTemplate,
    isDuplicating,
    openDeleteConfirm,
    isDeleting,
    canvasRef,
    exportPng,
    isExporting,
  } = useEditor();

  const selectedCount = selected.length;
  const hasSelection = selectedCount > 0;
  const canDistribute = selectedCount >= 3;

  return (
    
    <div className="h-full overflow-y-auto p-4 space-y-6">
      {/* ---------- Elements ---------- */}
      <div>
        <h2 className="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
          Elements
        </h2>
        <div className="grid grid-cols-1 gap-1.5">
          {TOOLS.map((tool) => {
            const Icon = tool.icon;
            return (
              <Button
                key={tool.type}
                variant="outline"
                className="w-full justify-start text-xs font-normal h-9 gap-2"
                onClick={() => addElement(tool.type)}
              >
                <Icon className="h-3.5 w-3.5 text-muted-foreground" />
                {tool.label}
              </Button>
            );
          })}
        </div>
      </div>

      {/* ---------- History ---------- */}
      <div>
        <h2 className="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
          History
        </h2>
        <div className="grid grid-cols-2 gap-2">
          <Button variant="secondary" size="sm" onClick={undo} disabled={!canUndo}>
            <Undo2 className="mr-1.5 h-3.5 w-3.5" />
            Undo
          </Button>
          <Button variant="secondary" size="sm" onClick={redo} disabled={!canRedo}>
            <Redo2 className="mr-1.5 h-3.5 w-3.5" />
            Redo
          </Button>
        </div>
      </div>

      {/* ---------- Alignment ---------- */}
      <div>
        <h2 className="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
          Align
        </h2>
        <div className="grid grid-cols-3 gap-1.5">
          {ALIGNMENT_ACTIONS.map(({ type, title, icon: Icon }) => (
            <Button
              key={type}
              variant="outline"
              size="icon"
              className="h-9 w-full"
              title={title}
              aria-label={title}
              disabled={!hasSelection}
              onClick={() => handleAlign(type)}
            >
              <Icon className="h-4 w-4" />
            </Button>
          ))}
        </div>
      </div>

      {/* ---------- Distribute ---------- */}
      <div>
        <h2 className="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
          Distribute
        </h2>
        <div className="grid grid-cols-2 gap-2">
          <Button
            variant="outline"
            size="sm"
            disabled={!canDistribute}
            onClick={() => handleAlign("distribute-horizontal")}
          >
            <AlignHorizontalSpaceBetween className="mr-1.5 h-3.5 w-3.5" />
            Horizontal
          </Button>

          <Button
            variant="outline"
            size="sm"
            disabled={!canDistribute}
            onClick={() => handleAlign("distribute-vertical")}
          >
            <AlignVerticalSpaceBetween className="mr-1.5 h-3.5 w-3.5" />
            Vertical
          </Button>
        </div>
      </div>

      {/* ---------- Template ---------- */}

      <div>

          <h2 className="mb-3 text-xs font-semibold uppercase tracking-wider text-muted-foreground">

              Template

          </h2>

          <div className="grid gap-2">

              <Button
                  onClick={openSaveDialog}
                  className="justify-start"
              >
                  <Save className="mr-2 h-4 w-4" />
                  Save
              </Button>

                

              <Button
                  variant="outline"
                  className="justify-start"
                  disabled
              >
                  <FolderOpen className="mr-2 h-4 w-4" />
                  Open
              </Button>

              <Button
                  variant="outline"
                  className="w-full justify-start text-xs font-normal h-9 gap-2"
                  disabled={isDuplicating}
                  onClick={duplicateTemplate}
              >
                  <Copy className="h-3.5 w-3.5 text-muted-foreground" />

                  {isDuplicating ? "Duplicating..." : "Duplicate"}
              </Button>

              <Button
                variant="outline"
                className="w-full justify-start text-xs font-normal h-9 gap-2 text-destructive hover:text-destructive"
                disabled={
                    !templateId ||
                    isDeleting ||
                    isDuplicating
                }
                onClick={openDeleteConfirm}
            >
                <Trash2 className="h-3.5 w-3.5" />

                {isDeleting
                    ? "Deleting..."
                    : "Delete"}
            </Button>

            <Button
                variant="outline"
                className="w-full justify-start text-xs font-normal h-9 gap-2"
                disabled={isExporting}
                onClick={exportPng}
            >
                {isExporting ? (
                    <>
                        <span className="h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent" />
                        Exporting...
                    </>
                ) : (
                    <>
                        <Download className="h-3.5 w-3.5 text-muted-foreground" />
                        Export PNG
                    </>
                )}
            </Button>

              <Button
                  variant="outline"
                  className="justify-start"
                  disabled
              >
                  <Upload className="mr-2 h-4 w-4" />
                  Publish
              </Button>

          </div>

      </div>
    </div>
  );
}