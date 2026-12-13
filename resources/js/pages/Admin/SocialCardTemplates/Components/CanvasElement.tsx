import { Rnd } from "react-rnd";

import {
    TemplateElement,
    PreviewData,
} from "../core/types";
import { ELEMENT_COMPONENTS } from "../Elements";

interface CanvasElementProps {
    element: TemplateElement;

    selected: boolean;

    previewData?: PreviewData;
    isExporting?: boolean;

    onClick: (
        shift: boolean
    ) => void;

    onChange: (
        id: TemplateElement["id"],
        values: Partial<TemplateElement>
    ) => void;
}



const GRID_SIZE = 10;

export default function CanvasElement({
    element,
    selected,
    previewData,
    onClick,
    onChange,
    isExporting,
}: CanvasElementProps) {

    const {
        id,
        type,
        width,
        height,
        x,
        y,
        background,
        color,
        radius,
    } = element;

    const Component =
        ELEMENT_COMPONENTS[
            type as keyof typeof ELEMENT_COMPONENTS
        ] ??
        ELEMENT_COMPONENTS.text;

        
    return (

        <Rnd
            size={{
                width: Number(width) || 100,
                height: Number(height) || 50,
            }}
            position={{
                x: Number(x) || 0,
                y: Number(y) || 0,
            }}
            bounds="parent"
            dragGrid={[
                GRID_SIZE,
                GRID_SIZE,
            ]}
            resizeGrid={[
                GRID_SIZE,
                GRID_SIZE,
            ]}
            enableResizing={selected}
            disableDragging={!selected}
            onDragStart={(event) => {

                const shift =
                    "shiftKey" in event
                        ? Boolean(event.shiftKey)
                        : false;

                onClick(shift);

            }}
            onDrag={(event, data) => {

                onChange(id, {

                    x: data.x,

                    y: data.y,

                });

            }}
            onDragStop={(event, data) => {

                onChange(id, {

                    x: Math.round(data.x / GRID_SIZE) * GRID_SIZE,

                    y: Math.round(data.y / GRID_SIZE) * GRID_SIZE,

                });

            }}
            onResize={(
                event,
                direction,
                ref,
                delta,
                position
            ) => {

                onChange(id, {

                    width: ref.offsetWidth,

                    height: ref.offsetHeight,

                    x: position.x,

                    y: position.y,

                });

            }}
            onResizeStop={(
                event,
                direction,
                ref,
                delta,
                position
            ) => {

                onChange(id, {

                    width:
                        Math.round(
                            ref.offsetWidth /
                                GRID_SIZE
                        ) * GRID_SIZE,

                    height:
                        Math.round(
                            ref.offsetHeight /
                                GRID_SIZE
                        ) * GRID_SIZE,

                    x:
                        Math.round(
                            position.x /
                                GRID_SIZE
                        ) * GRID_SIZE,

                    y:
                        Math.round(
                            position.y /
                                GRID_SIZE
                        ) * GRID_SIZE,

                });

            }}
            className={
                selected
                    ? "z-20 editor-element-selected"
                    : "z-0"
            }
        >

            <div
                onClick={(event) => {

                    event.stopPropagation();

                    onClick(
                        event.shiftKey
                    );

                }}
                style={{
                    background:
                        background ||
                        "transparent",

                    color:
                        color ||
                        "inherit",

                    borderRadius:
                        radius !== undefined
                            ? `${radius}px`
                            : undefined,
                }}
                className={`
                    flex
                    h-full
                    w-full
                    overflow-hidden
                    select-none
                    transition-all
                    items-center
                    justify-center

                    ${
                        selected && !isExporting
                            ? `
                                cursor-move
                                border
                                border-blue-600
                                ring-2
                                ring-blue-500/50
                                shadow-lg
                            `
                            : `
                                cursor-pointer
                                border
                                border-transparent
                                hover:border-slate-300
                            `
                    }
                `}
            >

                <Component
                    element={element}
                    previewData={previewData}
                />

            </div>
            

        </Rnd>

    );

}