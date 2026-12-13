import {
    useEffect,
    useRef,
    useState,
} from "react";

import { useEditor } from "../context/useEditor";

import CanvasElement from "./CanvasElement";

export default function Canvas() {
    const {
        elements,
        selected,
        handleSelect,
        updateElement,
        previewData,
        canvas,
        background,
        canvasRef,
        isExporting,
    } = useEditor();

    const viewportRef =
        useRef<HTMLDivElement | null>(
            null
        );

    const [scale, setScale] =
        useState(1);

    const selectedSet =
        new Set(selected);

    /*
     * ==================================================
     * FIT CANVAS TO VIEWPORT
     * ==================================================
     *
     * This allows presets with different dimensions
     * such as:
     *
     * 1200 x 630
     * 1200 x 1260
     * 1080 x 1080
     *
     * to fit inside the editor viewport.
     */
    useEffect(() => {
        const calculateScale = () => {
            const viewport =
                viewportRef.current;

            if (!viewport) {
                return;
            }

            const availableWidth =
                viewport.clientWidth - 64;

            const availableHeight =
                viewport.clientHeight - 64;

            if (
                availableWidth <= 0 ||
                availableHeight <= 0 ||
                canvas.width <= 0 ||
                canvas.height <= 0
            ) {
                return;
            }

            const scaleX =
                availableWidth /
                canvas.width;

            const scaleY =
                availableHeight /
                canvas.height;

            /*
             * Use the smaller scale so the entire
             * canvas remains visible.
             */
            const nextScale =
                Math.min(
                    scaleX,
                    scaleY,
                    1
                );

            setScale(
                Math.max(
                    nextScale,
                    0.1
                )
            );
        };

        calculateScale();

        const observer =
            new ResizeObserver(
                calculateScale
            );

        if (viewportRef.current) {
            observer.observe(
                viewportRef.current
            );
        }

        window.addEventListener(
            "resize",
            calculateScale
        );

        return () => {
            observer.disconnect();

            window.removeEventListener(
                "resize",
                calculateScale
            );
        };
    }, [
        canvas.width,
        canvas.height,
    ]);

    return (
        <div
            ref={viewportRef}
            className="relative flex flex-1 items-center justify-center overflow-auto bg-slate-100 p-8 dark:bg-slate-900"
        >
            {/*
             * This wrapper reserves the scaled canvas
             * space while keeping the actual canvas at
             * its original dimensions.
             */}
            <div
                style={{
                    width:
                        canvas.width *
                        scale,

                    height:
                        canvas.height *
                        scale,

                    flexShrink: 0,
                }}
            >
                <div
                    ref={canvasRef}
                    className="relative overflow-hidden shadow-lg"
                    style={{
                        width:
                            canvas.width,

                        height:
                            canvas.height,

                        transform:
                            `scale(${scale})`,

                        transformOrigin:
                            "top left",

                        background:
                            background.type ===
                            "color"
                                ? background.color
                                : undefined,

                        backgroundImage:
                            background.type ===
                                "image" &&
                            background.image
                                ? `url("${background.image}")`
                                : undefined,

                        backgroundSize:
                            "cover",

                        backgroundPosition:
                            "center",

                        backgroundRepeat:
                            "no-repeat",
                    }}
                    onClick={() =>
                        handleSelect(
                            -1,
                            false
                        )
                    }
                >
                    {elements.map(
                        (element) => (
                            <CanvasElement
                                key={
                                    element.id
                                }
                                element={
                                    element
                                }
                                selected={selectedSet.has(
                                    element.id
                                )}
                                previewData={
                                    previewData
                                }
                                isExporting={
                                    isExporting
                                }
                                onClick={(
                                    shift
                                ) =>
                                    handleSelect(
                                        element.id,
                                        shift
                                    )
                                }
                                onChange={
                                    updateElement
                                }
                            />
                        )
                    )}
                </div>
            </div>
        </div>
    );
}