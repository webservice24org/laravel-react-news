import { Type, Square, Image, Variable } from "lucide-react";
import { useMemo } from "react";

import { useEditor } from "../context/useEditor";
import { TemplateElement } from "../core/types";

const renderLayerIcon = (type: string) => {
  switch (type.toLowerCase()) {
    case "text":
    case "title":
    case "category":
    case "website":
      return <Type className="h-4 w-4 shrink-0 text-slate-500" />;
    case "image":
    case "logo":
      return <Image className="h-4 w-4 shrink-0 text-slate-500" />;
    case "variable":
      return <Variable className="h-4 w-4 shrink-0 text-slate-500" />;
    default:
      return <Square className="h-4 w-4 shrink-0 text-slate-500" />;
  }
};

const formatLayerLabel = (element: TemplateElement) => {
  const rawName = element.text || element.variable || element.type;
  if (!rawName) return "Unnamed Layer";
  return rawName.charAt(0).toUpperCase() + rawName.slice(1);
};

export default function LayerPanel() {
  const { elements, selected, handleSelect } = useEditor();

  const layers = useMemo(() => [...elements].reverse(), [elements]);
  const selectedSet = useMemo(() => new Set(selected), [selected]);

  return (
    <div className="flex flex-col border-b p-4">
      <div className="mb-3 flex items-center justify-between">
        <h2 className="font-semibold text-sm">Layers</h2>
        <span className="text-xs text-muted-foreground">
          {elements.length} {elements.length === 1 ? "item" : "items"}
        </span>
      </div>

      {layers.length === 0 ? (
        <div className="rounded-lg border border-dashed p-6 text-center text-xs text-muted-foreground">
          No layers added yet.
        </div>
      ) : (
        <div className="space-y-1.5 overflow-y-auto max-h-75 pr-1">
          {layers.map((element) => {
            const isSelected = selectedSet.has(element.id);

            return (
              <button
                key={String(element.id)}
                onClick={(e) => handleSelect(element.id, e.shiftKey)}
                className={`flex w-full items-center gap-2.5 rounded-md border px-3 py-2 text-left text-xs transition-colors ${
                  isSelected
                    ? "border-blue-500 bg-blue-50/50 font-medium text-blue-900 dark:border-blue-500 dark:bg-blue-950/40 dark:text-blue-100"
                    : "border-transparent bg-slate-50/60 hover:border-slate-200 hover:bg-slate-100 dark:bg-slate-800/40 dark:hover:border-slate-700 dark:hover:bg-slate-800"
                }`}
              >
                {renderLayerIcon(element.type)}
                <span className="truncate flex-1">
                  {formatLayerLabel(element)}
                </span>
              </button>
            );
          })}
        </div>
      )}
    </div>
  );
}