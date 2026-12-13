import { useCallback } from "react";

import {
  alignElements,
  distributeHorizontal,
  distributeVertical,
  AlignType,
} from "../utils/align";

import { CanvasSettings } from "./document";
import { TemplateElement } from "./types";

interface UseAlignmentParams {
  elements: TemplateElement[];
  selected: TemplateElement["id"][];
  setElements: (
    updater: TemplateElement[] | ((prev: TemplateElement[]) => TemplateElement[])
  ) => void;
  canvas?: CanvasSettings;
}

export function useAlignment({
  elements,
  selected,
  setElements,
  canvas,
}: UseAlignmentParams) {
  const align = useCallback(
    (type: AlignType) => {
      setElements((prevElements) =>
        alignElements(prevElements, selected, type, canvas)
      );
    },
    [selected, setElements, canvas]
  );

  const distributeH = useCallback(() => {
    setElements((prevElements) =>
      distributeHorizontal(prevElements, selected)
    );
  }, [selected, setElements]);

  const distributeV = useCallback(() => {
    setElements((prevElements) =>
      distributeVertical(prevElements, selected)
    );
  }, [selected, setElements]);

  return {
    align,
    distributeH,
    distributeV,
  };
}