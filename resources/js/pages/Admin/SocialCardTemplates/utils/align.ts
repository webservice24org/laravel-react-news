export type ElementId = number | string;

export interface AlignableElement {
    id: ElementId;
    x: number;
    y: number;
    width: number;
    height: number;
    [key: string]: any;
}

export type AlignType =
    | "left"
    | "center"
    | "right"
    | "top"
    | "middle"
    | "bottom"
    | "distribute-horizontal"
    | "distribute-vertical";

export interface CanvasBounds {
    width: number;
    height: number;
}

export function alignElements<T extends AlignableElement>(
    elements: T[],
    selected: ElementId[],
    type: AlignType,
    canvasBounds?: CanvasBounds
): T[] {
    if (type === "distribute-horizontal") {
        return distributeHorizontal(elements, selected);
    }

    if (type === "distribute-vertical") {
        return distributeVertical(elements, selected);
    }

    const items = elements.filter((e) => selected.includes(e.id));
    if (items.length === 0) return elements;

    let left: number;
    let right: number;
    let top: number;
    let bottom: number;

    // Single item selection aligns relative to canvas if canvas bounds are provided
    if (items.length === 1 && canvasBounds) {
        left = 0;
        right = canvasBounds.width;
        top = 0;
        bottom = canvasBounds.height;
    } else if (items.length >= 2) {
        left = Math.min(...items.map((e) => e.x));
        right = Math.max(...items.map((e) => e.x + e.width));
        top = Math.min(...items.map((e) => e.y));
        bottom = Math.max(...items.map((e) => e.y + e.height));
    } else {
        return elements;
    }

    const center = (left + right) / 2;
    const middle = (top + bottom) / 2;

    const selectedSet = new Set(selected);

    return elements.map((element) => {
        if (!selectedSet.has(element.id)) {
            return element;
        }

        switch (type) {
            case "left":
                return { ...element, x: Math.round(left) };

            case "center":
                return {
                    ...element,
                    x: Math.round(center - element.width / 2),
                };

            case "right":
                return {
                    ...element,
                    x: Math.round(right - element.width),
                };

            case "top":
                return { ...element, y: Math.round(top) };

            case "middle":
                return {
                    ...element,
                    y: Math.round(middle - element.height / 2),
                };

            case "bottom":
                return {
                    ...element,
                    y: Math.round(bottom - element.height),
                };

            default:
                return element;
        }
    });
}

export function distributeHorizontal<T extends AlignableElement>(
    elements: T[],
    selected: ElementId[]
): T[] {
    const items = elements
        .filter((e) => selected.includes(e.id))
        .sort((a, b) => a.x - b.x);

    if (items.length < 3) return elements;

    const first = items[0];
    const last = items[items.length - 1];

    const totalWidth = items.reduce((sum, item) => sum + item.width, 0);
    const available = last.x + last.width - first.x;
    const spacing = (available - totalWidth) / (items.length - 1);

    let currentX = first.x;
    const map = new Map<ElementId, T>();

    items.forEach((item) => {
        map.set(item.id, {
            ...item,
            x: Math.round(currentX),
        });
        currentX += item.width + spacing;
    });

    return elements.map((element) => map.get(element.id) ?? element);
}

export function distributeVertical<T extends AlignableElement>(
    elements: T[],
    selected: ElementId[]
): T[] {
    const items = elements
        .filter((e) => selected.includes(e.id))
        .sort((a, b) => a.y - b.y);

    if (items.length < 3) return elements;

    const first = items[0];
    const last = items[items.length - 1];

    const totalHeight = items.reduce((sum, item) => sum + item.height, 0);
    const available = last.y + last.height - first.y;
    const spacing = (available - totalHeight) / (items.length - 1);

    let currentY = first.y;
    const map = new Map<ElementId, T>();

    items.forEach((item) => {
        map.set(item.id, {
            ...item,
            y: Math.round(currentY),
        });
        currentY += item.height + spacing;
    });

    return elements.map((element) => map.get(element.id) ?? element);
}