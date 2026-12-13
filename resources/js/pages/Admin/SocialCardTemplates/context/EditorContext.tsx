import {
    createContext,
    ReactNode,
    RefObject,
    useCallback,
    useEffect,
    useMemo,
    useRef,
    useState,
} from "react";
import { toast } from "react-hot-toast";

import { createElement } from "../core/createElement";
import {
    createSocialCardFromPreset,
} from "../core/createSocialCardFromPreset";
import {
    DEFAULT_DOCUMENT,
    EditorDocument,
    CanvasSettings,
    BackgroundSettings,
} from "../core/document";
import {
    deserializeDocument,
    exportTemplatePayload,
} from "../core/documentSerializer";
import { exportElementToPng } from "../core/exportPng";
import {
    getSocialCardPreset,
} from "../core/presets";
import { DEFAULT_PREVIEW } from "../core/preview";
import {
    TemplateElement,
    SocialCardTemplate,
    EditorMode,
    PreviewData,
    LogoData,
} from "../core/types";
import { useAlignment } from "../core/useAlignment";
import useEditorHistory from "../core/useEditorHistory";
import { useKeyboardShortcuts } from "../core/useKeyboardShortcuts";
import { useSelection } from "../core/useSelection";
import {
    saveTemplate,
    duplicateTemplate as duplicateTemplateRequest,
    deleteTemplate as deleteTemplateRequest,
} from "../services/templateRepository";
import {
    mapNewsToPreviewData,
    formatPublishedDate,
} from "../utils/previewData";

export interface EditorContextType {
    document: EditorDocument;
    previewNews: PreviewNews[];
    elements: TemplateElement[];
    canvas: CanvasSettings;
    background: BackgroundSettings;
    canvasRef: React.RefObject<HTMLDivElement | null>;
    selected: TemplateElement["id"][];
    previewData: typeof DEFAULT_PREVIEW;
    active: TemplateElement | null;
    canUndo: boolean;
    canRedo: boolean;
    isSaving: boolean;
    isDirty: boolean;
    duplicateTemplate(): void;
    performDuplicateTemplate(): void;
    duplicateConfirmOpen: boolean;
    closeDuplicateConfirm(): void;
    isDuplicating: boolean;
    saveAndDuplicateTemplate(): void;
    isDeleting: boolean;
    deleteConfirmOpen: boolean;
    openDeleteConfirm(): void;
    closeDeleteConfirm(): void;
    performDeleteTemplate(): void;
    saveDialogOpen: boolean;
    templateId: number | null;
    templateName: string;
    templateSlug: string;
    templateStatus: boolean;
    setTemplateId(id: number | null): void;
    setTemplateName(name: string): void;
    setTemplateSlug(slug: string): void;
    setTemplateStatus(status: boolean): void;
    openSaveDialog(): void;
    closeSaveDialog(): void;
    saveTemplate(values: {
        name: string;
        slug: string;
        status: boolean;
    }): void;

    addElement(type: string): void;

    updateElement(
        id: TemplateElement["id"],
        values: Partial<TemplateElement>
    ): void;

    updateCanvas(values: Partial<CanvasSettings>): void;

    updateBackground(
        values: Partial<BackgroundSettings>
    ): void;

    handleSelect(
        id: TemplateElement["id"] | -1,
        shift: boolean
    ): void;

    align: ReturnType<typeof useAlignment>["align"];

    undo(): void;

    redo(): void;
    
    exportPng: () => Promise<void>;
    isExporting: boolean;
     mode: EditorMode;

    setMode: React.Dispatch<
        React.SetStateAction<EditorMode>
    >;
}

export const EditorContext =
    createContext<EditorContextType | null>(null);

    

interface PreviewLogo {
    type: string;
    path?: string | null;
    url?: string | null;
    alt?: string | null;
}



interface EditorProviderProps {
    template?: SocialCardTemplate | null;

    previewNews: PreviewNews[];

    previewLogo?: LogoData | null;

    mode?: EditorMode;

    news?: PreviewNews | null;

    previewData?: PreviewData | null;

    children: React.ReactNode;
    presetKey?: string | null;
}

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

export function EditorProvider({
    children,
    template = null,
    previewNews = [],
    previewLogo = null,
    mode: initialMode = "template",
    news = null,
    previewData: initialPreviewData = null,
    presetKey = null,
}: EditorProviderProps) {

    const canvasRef =
        useRef<HTMLDivElement>(null);

    const [mode, setMode] =
        useState<EditorMode>(initialMode);

    const [newsPreviewData, setNewsPreviewData] =
    useState<typeof DEFAULT_PREVIEW | null>(
        initialPreviewData
    );

    useEffect(() => {
    if (initialMode === "news") {
        setNewsPreviewData(
            initialPreviewData
                ? {
                      ...initialPreviewData,

                      published_at:
                          formatPublishedDate(
                              initialPreviewData.published_at
                          ),
                  }
                : null
        );

        setMode("news");

        return;
    }

    setNewsPreviewData(null);

    setMode("template");
}, [
    initialMode,
    initialPreviewData,
]);

    /*
     * ==================================================
     * INITIAL DOCUMENT
     * ==================================================
     */

    

   const initialDocument = useMemo<EditorDocument>(() => {
        /*
        * ==================================================
        * 1. EXISTING SAVED TEMPLATE
        * ==================================================
        *
        * If a template already exists, always restore the
        * saved document. This is important when reopening
        * a social card from the template list.
        */
        if (
            template &&
            template.template_json
        ) {
            return deserializeDocument(
                template.template_json
            );
        }

        /*
        * ==================================================
        * 2. PRESET
        * ==================================================
        *
        * When creating a new social card from a news post,
        * resolve the preset key into the actual preset
        * definition.
        */
        if (presetKey) {
            const preset =
                getSocialCardPreset(
                    presetKey
                );

            if (preset) {
                /*
                * Build preview data directly from the
                * selected news post.
                *
                * This avoids depending on the previewData
                * variable declared later in this hook.
                */
                const presetPreviewData =
                    initialPreviewData ??
                    DEFAULT_PREVIEW;

                return createSocialCardFromPreset(
                    preset,
                    presetPreviewData
                );
            }
        }

        /*
        * ==================================================
        * 3. NORMAL BLANK DOCUMENT
        * ==================================================
        */
        return structuredClone(
            DEFAULT_DOCUMENT
        );
    }, [
        template,
        presetKey,
        initialPreviewData,
    ]);

    /*
     * ==================================================
     * DOCUMENT HISTORY
     * ==================================================
     */

    const {
        state: document,
        set: setDocument,
        undo,
        redo,
        canUndo,
        canRedo,
    } = useEditorHistory<EditorDocument>(
        initialDocument
    );

    /*
     * ==================================================
     * SAVED DOCUMENT SNAPSHOT
     *
     * This is the document that represents the last
     * successfully loaded/saved version.
     * ==================================================
     */

    const savedDocumentRef =
        useRef<EditorDocument>(
            structuredClone(initialDocument)
        );

    /*
     * Reset the saved snapshot when a different
     * template is loaded.
     */

    useEffect(() => {
        savedDocumentRef.current =
            structuredClone(initialDocument);
    }, [initialDocument]);

    /*
     * ==================================================
     * DIRTY STATE
     *
     * Instead of manually calling setIsDirty(true)
     * from many places, compare the current document
     * with the last saved document.
     * ==================================================
     */

    const isDirty = useMemo(() => {
        return (
            JSON.stringify(document) !==
            JSON.stringify(savedDocumentRef.current)
        );
    }, [document]);

    /*
     * ==================================================
     * DOCUMENT VALUES
     * ==================================================
     */

    const elements = document.elements;

    const canvas = document.canvas;

    const background = document.background;

    
    const previewData = useMemo(() => {
        if (mode === "news") {
            return (
                newsPreviewData ??
                initialPreviewData ??
                DEFAULT_PREVIEW
            );
        }

        return previewNews.length > 0
            ? mapNewsToPreviewData(
                previewNews[0],
                previewLogo
            )
            : DEFAULT_PREVIEW;
    }, [
        mode,
        newsPreviewData,
        initialPreviewData,
        previewNews,
        previewLogo,
    ]);

    /*
     * ==================================================
     * SELECTION
     * ==================================================
     */

    const {
        selected,
        setSelected,
        handleSelect,
    } = useSelection([]);

    /*
     * ==================================================
     * DOCUMENT UPDATER
     *
     * Every document modification should go through
     * this function.
     * ==================================================
     */

    const updateDocument = useCallback(
        (
            updater:
                | EditorDocument
                | ((
                      previous: EditorDocument
                  ) => EditorDocument)
        ) => {
            setDocument(updater);
        },
        [setDocument]
    );

    /*
     * ==================================================
     * ELEMENT UPDATER
     * ==================================================
     */

    const setElements = useCallback(
        (
            updater:
                | TemplateElement[]
                | ((
                      previous: TemplateElement[]
                  ) => TemplateElement[])
        ) => {
            updateDocument(
                (previousDocument) => ({
                    ...previousDocument,

                    elements:
                        typeof updater === "function"
                            ? updater(
                                  previousDocument.elements
                              )
                            : updater,
                })
            );
        },
        [updateDocument]
    );

    /*
     * ==================================================
     * ALIGNMENT
     * ==================================================
     */

    const { align } = useAlignment({
        elements,
        selected,
        setElements,
        canvas,
    });

    /*
     * ==================================================
     * ADD ELEMENT
     * ==================================================
     */

    const addElement = useCallback(
        (type: string) => {
            const element =
                createElement(type);

            setElements(
                (previous) => [
                    ...previous,
                    element,
                ]
            );

            setSelected([element.id]);
        },
        [
            setElements,
            setSelected,
        ]
    );

    /*
     * ==================================================
     * UPDATE ELEMENT
     * ==================================================
     */

    const updateElement = useCallback(
        (
            id: TemplateElement["id"],
            values: Partial<TemplateElement>
        ) => {
            setElements(
                (previousElements) =>
                    previousElements.map(
                        (element) =>
                            element.id === id
                                ? {
                                      ...element,
                                      ...values,
                                  }
                                : element
                    )
            );
        },
        [setElements]
    );

    /*
     * ==================================================
     * UPDATE CANVAS
     * ==================================================
     */

    const updateCanvas = useCallback(
        (
            values: Partial<CanvasSettings>
        ) => {
            updateDocument(
                (previousDocument) => ({
                    ...previousDocument,

                    canvas: {
                        ...previousDocument.canvas,
                        ...values,
                    },
                })
            );
        },
        [updateDocument]
    );

    /*
     * ==================================================
     * UPDATE BACKGROUND
     * ==================================================
     */

    const updateBackground =
        useCallback(
            (
                values: Partial<BackgroundSettings>
            ) => {
                updateDocument(
                    (previousDocument) => ({
                        ...previousDocument,

                        background: {
                            ...previousDocument.background,
                            ...values,
                        },
                    })
                );
            },
            [updateDocument]
        );

    /*
     * ==================================================
     * TEMPLATE METADATA
     * ==================================================
     */

    const [
        templateId,
        setTemplateId,
    ] = useState<number | null>(
        template?.id ?? null
    );

    const [
        templateName,
        setTemplateName,
    ] = useState(
        template?.name ?? ""
    );

    const [
        templateSlug,
        setTemplateSlug,
    ] = useState(
        template?.slug ?? ""
    );

    const [
        templateStatus,
        setTemplateStatus,
    ] = useState(
        template?.status ?? true
    );

    /*
     * Update metadata when opening another template.
     */

    useEffect(() => {
        setTemplateId(
            template?.id ?? null
        );

        setTemplateName(
            template?.name ?? ""
        );

        setTemplateSlug(
            template?.slug ?? ""
        );

        setTemplateStatus(
            template?.status ?? true
        );
    }, [template]);

    /*
     * ==================================================
     * SAVE DIALOG
     * ==================================================
     */

    const [
        saveDialogOpen,
        setSaveDialogOpen,
    ] = useState(false);

    const openSaveDialog =
        useCallback(() => {
            setSaveDialogOpen(true);
        }, []);

    const closeSaveDialog =
        useCallback(() => {
            setSaveDialogOpen(false);
        }, []);

    /*
     * ==================================================
     * SAVE / DUPLICATE STATE
     * ==================================================
     */

    const [
        isSaving,
        setIsSaving,
    ] = useState(false);

    const [
        isDuplicating,
        setIsDuplicating,
    ] = useState(false);

    const [
        duplicateConfirmOpen,
        setDuplicateConfirmOpen,
    ] = useState(false);

    const [
    isDeleting,
    setIsDeleting,
    ] = useState(false);

    const [
        deleteConfirmOpen,
        setDeleteConfirmOpen,
    ] = useState(false);

    /*
     * ==================================================
     * SAVE TEMPLATE
     * ==================================================
     */

    const handleSaveTemplate =
        useCallback(
            (values: {
                name: string;
                slug: string;
                status: boolean;
            }) => {
                if (isSaving) {
                    return;
                }

                setTemplateName(
                    values.name
                );

                setTemplateSlug(
                    values.slug
                );

                setTemplateStatus(
                    values.status
                );

                const payload = {
                    name: values.name,
                    slug: values.slug,
                    status: values.status,

                    ...(mode === "news" && news?.id
                        ? {
                            news_post_id: news.id,
                        }
                        : {}),

                    ...exportTemplatePayload(
                        document
                    ),
                };

                setIsSaving(true);

                saveTemplate(
                    payload,
                    templateId ?? undefined,
                    {
                        onSuccess: () => {
                            /*
                             * Mark the current document as
                             * the new saved version.
                             */

                            savedDocumentRef.current =
                                structuredClone(
                                    document
                                );

                            closeSaveDialog();

                            toast.success(
                                templateId
                                    ? "Template updated successfully."
                                    : "Template saved successfully."
                            );
                        },

                        onError: () => {
                            toast.error(
                                "An error occurred while saving the template."
                            );
                        },

                        onFinish: () => {
                            setIsSaving(false);
                        },
                    }
                );
            },
            [
                document,
                templateId,
                isSaving,
                closeSaveDialog,
            ]
        );

    /*
     * ==================================================
     * PERFORM DUPLICATE
     * ==================================================
     */

    const performDuplicateTemplate =
        useCallback(() => {
            if (
                !templateId ||
                isDuplicating
            ) {
                return;
            }

            setIsDuplicating(true);

            duplicateTemplateRequest(
                templateId,
                {
                    onSuccess: () => {
                        toast.success(
                            "Template duplicated successfully."
                        );

                        setDuplicateConfirmOpen(
                            false
                        );
                    },

                    onError: () => {
                        toast.error(
                            "Failed to duplicate template."
                        );
                    },

                    onFinish: () => {
                        setIsDuplicating(
                            false
                        );
                    },
                }
            );
        }, [
            templateId,
            isDuplicating,
        ]);

       

    /*
     * ==================================================
     * SAVE AND DUPLICATE
     * ==================================================
     */

    const saveAndDuplicateTemplate =
        useCallback(() => {
            if (
                !templateId ||
                isSaving ||
                isDuplicating
            ) {
                return;
            }

            const payload = {
                name: templateName,

                slug: templateSlug,

                status: templateStatus,

                ...exportTemplatePayload(
                    document
                ),
            };

            setIsSaving(true);

            saveTemplate(
                payload,
                templateId,
                {
                    onSuccess: () => {
                        /*
                         * Current version is now saved.
                         */

                        savedDocumentRef.current =
                            structuredClone(
                                document
                            );

                        toast.success(
                            "Changes saved. Duplicating template..."
                        );

                        setDuplicateConfirmOpen(
                            false
                        );

                        /*
                         * Now duplicate the saved template.
                         */

                        setIsDuplicating(
                            true
                        );

                        duplicateTemplateRequest(
                            templateId,
                            {
                                onSuccess: () => {
                                    toast.success(
                                        "Template duplicated successfully."
                                    );
                                },

                                onError: () => {
                                    toast.error(
                                        "Failed to duplicate template."
                                    );
                                },

                                onFinish: () => {
                                    setIsDuplicating(
                                        false
                                    );
                                },
                            }
                        );
                    },

                    onError: () => {
                        toast.error(
                            "Could not save changes. Template was not duplicated."
                        );
                    },

                    onFinish: () => {
                        setIsSaving(false);
                    },
                }
            );
        }, [
            document,
            templateId,
            templateName,
            templateSlug,
            templateStatus,
            isSaving,
            isDuplicating,
        ]);

    /*
     * ==================================================
     * DUPLICATE ENTRY POINT
     *
     * This is what Toolbar calls.
     * ==================================================
     */

    const duplicateTemplate =
        useCallback(() => {
            console.log(
                "DUPLICATE CLICKED",
                {
                    templateId,
                    isDirty,
                    duplicateConfirmOpen,
                }
            );

            if (
                !templateId ||
                isDuplicating
            ) {
                return;
            }

            if (isDirty) {
                console.log(
                    "OPENING DUPLICATE CONFIRM"
                );

                setDuplicateConfirmOpen(
                    true
                );

                return;
            }

            console.log(
                "DIRECT DUPLICATE"
            );

            performDuplicateTemplate();
        }, [
            templateId,
            isDuplicating,
            isDirty,
            duplicateConfirmOpen,
            performDuplicateTemplate,
        ]);

    /*
     * ==================================================
     * CLOSE DUPLICATE CONFIRM
     * ==================================================
     */

    const closeDuplicateConfirm =
        useCallback(() => {
            if (!isDuplicating) {
                setDuplicateConfirmOpen(
                    false
                );
            }
        }, [isDuplicating]);

     /*
        * ==================================================
        * DELETE TEMPLATE
        * ==================================================
        */

        const openDeleteConfirm = useCallback(() => {
            if (!templateId || isDeleting) {
                return;
            }

            setDeleteConfirmOpen(true);
        }, [
            templateId,
            isDeleting,
        ]);

        const closeDeleteConfirm = useCallback(() => {
            if (isDeleting) {
                return;
            }

            setDeleteConfirmOpen(false);
        }, [
            isDeleting,
        ]);

        const performDeleteTemplate = useCallback(() => {
            if (!templateId || isDeleting) {
                return;
            }

            setIsDeleting(true);

            deleteTemplateRequest(
                templateId,
                {
                    onSuccess: () => {
                        toast.success(
                            "Template deleted successfully."
                        );

                        setDeleteConfirmOpen(false);
                    },

                    onError: () => {
                        toast.error(
                            "Failed to delete template."
                        );
                    },

                    onFinish: () => {
                        setIsDeleting(false);
                    },
                }
            );
        }, [
            templateId,
            isDeleting,
        ]);

        /*
     * ==================================================
     * Export png
     * ==================================================
     */
        const [isExporting, setIsExporting] =
            useState(false);

        const exportPng = async () => {
            if (isExporting) {
                return;
            }

            if (!canvasRef.current) {
                toast.error(
                    "Unable to export: canvas was not found."
                );

                return;
            }

            try {
                setIsExporting(true);

                await new Promise<void>((resolve) => {
                    requestAnimationFrame(() => {
                        resolve();
                    });
                });

                await exportElementToPng(
                    canvasRef.current,
                    {
                        filename:
                            template?.slug ||
                            "social-card",
                        pixelRatio: 2,
                    }
                );

                toast.success(
                    "PNG exported successfully."
                );
            } catch (error) {
                console.error(
                    "PNG export failed:",
                    error
                );

                let message =
                    "Failed to export PNG.";

                if (error instanceof Error) {
                    if (
                        error.message.includes(
                            "invalid dimensions"
                        )
                    ) {
                        message =
                            "Unable to export: canvas has invalid dimensions.";
                    } else if (
                        error.message.includes(
                            "not found"
                        )
                    ) {
                        message =
                            "Unable to export: canvas was not found.";
                    } else if (
                        error.message
                    ) {
                        message =
                            `PNG export failed: ${error.message}`;
                    }
                }

                toast.error(message);
            } finally {
                setIsExporting(false);
            }
        };

    /*
     * ==================================================
     * ACTIVE ELEMENT
     * ==================================================
     */

    const active =
        selected.length === 1
            ? elements.find(
                  (element) =>
                      element.id ===
                      selected[0]
              ) ?? null
            : null;

    /*
     * ==================================================
     * KEYBOARD SHORTCUTS
     * ==================================================
     */

    useKeyboardShortcuts({
        elements,
        selected,
        setElements,
        setSelected,
        undo,
        redo,
        canUndo,
        canRedo,
    });

    /*
     * ==================================================
     * CONTEXT VALUE
     * ==================================================
     */

    const value = useMemo(
        () => ({
            document,
            previewNews,
            elements,
            canvas,
            background,
            selected,
            previewData,
            active,
            canUndo,
            canRedo,
            isSaving,
            isDirty,
            saveDialogOpen,
            duplicateTemplate,
            performDuplicateTemplate,
            duplicateConfirmOpen,
            closeDuplicateConfirm,
            isDuplicating,
            isDeleting,
            deleteConfirmOpen,
            openDeleteConfirm,
            closeDeleteConfirm,
            performDeleteTemplate,
            saveAndDuplicateTemplate,
            templateId,
            templateName,
            templateSlug,
            templateStatus,
            setTemplateId,
            setTemplateName,
            setTemplateSlug,
            setTemplateStatus,
            openSaveDialog,
            closeSaveDialog,
            saveTemplate:
                handleSaveTemplate,
            addElement,
            updateElement,
            updateCanvas,
            updateBackground,
            handleSelect,
            align,
            undo,
            redo,
            canvasRef,
            exportPng,
            isExporting,
            mode,
            setMode,
        }),
        [
            document,
            previewNews,
            elements,
            canvas,
            background,
            selected,
            previewData,
            active,
            canUndo,
            canRedo,
            isSaving,
            isDirty,
            saveDialogOpen,
            duplicateTemplate,
            performDuplicateTemplate,
            duplicateConfirmOpen,
            closeDuplicateConfirm,
            isDuplicating,
            saveAndDuplicateTemplate,
            isDeleting,
            deleteConfirmOpen,
            openDeleteConfirm,
            closeDeleteConfirm,
            performDeleteTemplate,
            templateId,
            templateName,
            templateSlug,
            templateStatus,
            openSaveDialog,
            closeSaveDialog,
            handleSaveTemplate,
            addElement,
            updateElement,
            updateCanvas,
            updateBackground,
            handleSelect,
            align,
            undo,
            redo,
            canvasRef,
            exportPng,
            isExporting,
            mode,
            setMode,
        ]
    );

    return (
        <EditorContext.Provider
            value={value}
        >
            {children}
        </EditorContext.Provider>
    );

}