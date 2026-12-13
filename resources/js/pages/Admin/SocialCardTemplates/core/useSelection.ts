import { useState, useCallback } from "react";

import { TemplateElement } from "./types";

export function useSelection(initialSelected: TemplateElement["id"][] = []) {
    const [selected, setSelected] = useState<TemplateElement["id"][]>(initialSelected);

    const handleSelect = useCallback((id: TemplateElement["id"] | -1, shift: boolean) => {
        // Deselect command from background click or invalid ID
        if (id === -1 || id === null) {
            setSelected([]);
            return;
        }

        if (shift) {
            setSelected((prev) =>
                prev.includes(id)
                    ? prev.filter((item) => item !== id)
                    : [...prev, id]
            );
        } else {
            setSelected([id]);
        }
    }, []);

    return {
        selected,
        setSelected,
        handleSelect,
    };
}