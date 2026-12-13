import { useEffect } from "react";

import { TemplateElement } from "./types";

// Helper to check if the user is typing in an input element
const isTypingInInput = (target: EventTarget | null) => {
  return (
    target instanceof HTMLInputElement ||
    target instanceof HTMLTextAreaElement ||
    (target instanceof HTMLElement && target.isContentEditable)
  );
};

interface UseKeyboardShortcutsParams {
  elements: TemplateElement[];
  selected: TemplateElement["id"][];
  setElements: (
    updater: TemplateElement[] | ((prev: TemplateElement[]) => TemplateElement[])
  ) => void;
  setSelected: (selected: TemplateElement["id"][]) => void;
  undo: () => void;
  redo: () => void;
  canUndo: boolean;
  canRedo: boolean;
}

export function useKeyboardShortcuts({
  elements,
  selected,
  setElements,
  setSelected,
  undo,
  redo,
  canUndo,
  canRedo,
}: UseKeyboardShortcutsParams) {
  useEffect(() => {
    function handleKeyDown(e: KeyboardEvent) {
      const typing = isTypingInInput(e.target);

      // 1. Undo / Redo
      if ((e.ctrlKey || e.metaKey) && !typing) {
        const key = e.key.toLowerCase();
        if (key === "z") {
          if (e.shiftKey) {
            if (canRedo) {
              e.preventDefault();
              redo();
            }
          } else {
            if (canUndo) {
              e.preventDefault();
              undo();
            }
          }
          return;
        }
        if (key === "y") {
          if (canRedo) {
            e.preventDefault();
            redo();
          }
          return;
        }
      }

      // Skip remaining shortcuts if user is typing in an input
      if (typing) return;

      const selectedSet = new Set(selected);

      // 2. Delete / Backspace
      if (
        selected.length > 0 &&
        (e.key === "Delete" || e.key === "Backspace")
      ) {
        e.preventDefault();
        setElements((prev) => prev.filter((el) => !selectedSet.has(el.id)));
        setSelected([]);
        return;
      }

      // 3. Duplicate (Cmd/Ctrl + D)
      if (
        (e.ctrlKey || e.metaKey) &&
        e.key.toLowerCase() === "d" &&
        selected.length > 0
      ) {
        e.preventDefault();
        
        let newCopies: TemplateElement[] = [];

        setElements((prev) => {
          const copies = prev
            .filter((el) => selectedSet.has(el.id))
            .map((el) => ({
              ...el,
              id: typeof crypto !== "undefined" && crypto.randomUUID
                ? crypto.randomUUID()
                : `${Date.now()}-${Math.random()}`,
              x: el.x + 20,
              y: el.y + 20,
            }));

          newCopies = copies;
          return [...prev, ...copies];
        });

        setSelected(newCopies.map((c) => c.id));
        return;
      }

      // 4. Arrow Key Nudging
      if (
        selected.length > 0 &&
        ["ArrowLeft", "ArrowRight", "ArrowUp", "ArrowDown"].includes(e.key)
      ) {
        e.preventDefault();
        const step = e.shiftKey ? 10 : 1;
        let dx = 0;
        let dy = 0;

        if (e.key === "ArrowLeft") dx = -step;
        if (e.key === "ArrowRight") dx = step;
        if (e.key === "ArrowUp") dy = -step;
        if (e.key === "ArrowDown") dy = step;

        setElements((prev) =>
          prev.map((el) =>
            selectedSet.has(el.id)
              ? { ...el, x: el.x + dx, y: el.y + dy }
              : el
          )
        );
      }
    }

    window.addEventListener("keydown", handleKeyDown);
    return () => window.removeEventListener("keydown", handleKeyDown);
  }, [
    elements,
    selected,
    setElements,
    setSelected,
    undo,
    redo,
    canUndo,
    canRedo,
  ]);
}