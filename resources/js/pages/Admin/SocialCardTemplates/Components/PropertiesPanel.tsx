declare function route( name: string, params?: any): string;

import { Input } from "@/components/ui/input";

import { useEditor } from "../context/useEditor";
import { TemplateElement } from "../core/types";
import { SMART_VARIABLES } from "../core/variables";

const getPreviewText = (variable: string | null): string => {
    if (!variable) return "Text";

    const matched = SMART_VARIABLES.find(
        (item) => item.key === variable
    );

    return matched
        ? `{${matched.key}}`
        : `{${variable}}`;
};

const sanitizeColor = (
    color: string | undefined,
    defaultHex: string
): string => {
    if (
        !color ||
        color === "transparent" ||
        !color.startsWith("#")
    ) {
        return defaultHex;
    }

    if (color.length === 4) {
        return `#${color[1]}${color[1]}${color[2]}${color[2]}${color[3]}${color[3]}`;
    }

    return color;
};

export default function PropertiesPanel() {
    const {
        active,
        updateElement,

        background,
        updateBackground,
        templateId,
    } = useEditor();

    const isTextual =
        active &&
        ["text", "title", "category", "website"].includes(
            active.type || ""
        );

    const isShape =
        active?.type === "rectangle";

    const onChange = (
        values: Partial<TemplateElement>
    ) => {
        if (!active) return;

        updateElement(
            active.id,
            values
        );
    };

    const handleNumberChange = (
        key: keyof TemplateElement,
        value: string
    ) => {
        if (value === "") {
            onChange({
                [key]: 0,
            });

            return;
        }

        const num = Number(value);

        if (!isNaN(num)) {
            onChange({
                [key]: num,
            });
        }
    };

    return (
        <div className="space-y-4 overflow-y-auto p-4 text-xs">

            {/* ================================================== */}
            {/* CANVAS BACKGROUND */}
            {/* ================================================== */}

            <div className="space-y-3 border-b pb-4">

                <div className="flex items-center justify-between">
                    <h2 className="text-sm font-semibold">
                        Canvas Background
                    </h2>

                    <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium uppercase text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                        Canvas
                    </span>
                </div>

                {/* Background Type */}

                <div className="space-y-1">
                    <label className="font-medium text-muted-foreground">
                        Background Type
                    </label>

                    <select
                        value={
                            background.type ||
                            "color"
                        }
                        onChange={(event) => {
                            const type =
                                event.target.value as
                                    | "color"
                                    | "image";

                            updateBackground({
                                type,
                            });
                        }}
                        className="h-8 w-full rounded-md border border-input bg-background px-2 text-xs shadow-sm focus:outline-none focus:ring-1 focus:ring-ring"
                    >
                        <option value="color">
                            Color
                        </option>

                        <option value="image">
                            Image
                        </option>
                    </select>
                </div>

                {/* Color Background */}

                {background.type ===
                    "color" && (
                    <div className="space-y-1">
                        <label className="text-[11px] text-slate-500">
                            Background Color
                        </label>

                        <Input
                            type="color"
                            className="h-9 w-full cursor-pointer p-0.5"
                            value={
                                sanitizeColor(
                                    background.color,
                                    "#ffffff"
                                )
                            }
                            onChange={(event) => {
                                updateBackground({
                                    color:
                                        event
                                            .target
                                            .value,
                                });
                            }}
                        />
                    </div>
                )}

                {/* Image Background */}

                {background.type === "image" && (
    <div className="space-y-2">
        <div className="space-y-1">
            <label className="text-[11px] text-slate-500">
                Background Image
            </label>

            <Input
                type="file"
                accept="image/jpeg,image/png,image/webp"
                className="h-9 cursor-pointer text-xs"
                disabled={!templateId}
                onChange={async (event) => {
                    const file =
                        event.target.files?.[0];

                    if (!file) {
                        return;
                    }

                    /*
                     * A background image belongs to a
                     * saved template, so we need its ID.
                     */
                    if (!templateId) {
                        console.error(
                            "Cannot upload background image: template has not been saved yet."
                        );

                        event.target.value = "";

                        return;
                    }

                    try {
                        const formData =
                            new FormData();

                        formData.append(
                            "image",
                            file
                        );

                        const response =
                            await fetch(
                                route(
                                    "admin.social-card-templates.background-image",
                                    {
                                        social_card_template:
                                            templateId,
                                    }
                                ),
                                {
                                    method: "POST",
                                    body: formData,

                                    headers: {
                                        Accept:
                                            "application/json",

                                        "X-CSRF-TOKEN":
                                            document
                                                .querySelector(
                                                    'meta[name="csrf-token"]'
                                                )
                                                ?.getAttribute(
                                                    "content"
                                                ) || "",
                                    },
                                }
                            );

                                  if (!response.ok) {
                                      let message =
                                          "Background image upload failed.";

                                      try {
                                          const errorData =
                                              await response.json();

                                          if (
                                              errorData?.message
                                          ) {
                                              message =
                                                  errorData.message;
                                          }
                                      } catch {
                                          // Ignore JSON parsing errors.
                                      }

                                      throw new Error(
                                          message
                                      );
                                  }

                                  const data =
                                      await response.json();

                                  if (!data?.url) {
                                      throw new Error(
                                          "Upload succeeded but no image URL was returned."
                                      );
                                  }

                                  /*
                                  * Update the editor document with
                                  * the newly uploaded image.
                                  */
                                  updateBackground({
                                      type: "image",
                                      image: data.url,
                                  });

                              } catch (error) {
                                  console.error(
                                      "Background image upload error:",
                                      error
                                  );
                              } finally {
                                  /*
                                  * Allow selecting the same file
                                  * again later.
                                  */
                                  event.target.value = "";
                              }
                          }}
                      />
                  </div>

                  {!templateId && (
                      <p className="text-[11px] text-muted-foreground">
                          Save the template before uploading a
                          background image.
                      </p>
                  )}

                  {background.image && (
                      <div className="overflow-hidden rounded-md border bg-slate-50 dark:bg-slate-900">
                          <img
                              src={background.image}
                              alt="Background preview"
                              className="h-24 w-full object-cover"
                          />
                      </div>
                  )}

                  {background.image && (
                      <button
                          type="button"
                          className="h-8 w-full rounded-md border border-input bg-background px-3 text-xs font-medium hover:bg-accent hover:text-accent-foreground"
                          onClick={() => {
                              updateBackground({
                                  image: "",
                              });
                          }}
                      >
                          Clear Background Image
                      </button>
                  )}
              </div>
          )}

            </div>


            {/* ================================================== */}
            {/* ELEMENT PROPERTIES */}
            {/* ================================================== */}

            {!active ? (
                <div className="flex h-24 items-center justify-center text-center text-xs text-muted-foreground">
                    Select an element to edit its properties.
                </div>
            ) : (
                <>
                    {/* Header */}

                    <div className="flex items-center justify-between border-b pb-2">
                        <h2 className="text-sm font-semibold">
                            Properties
                        </h2>

                        <span className="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium uppercase text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                            {active.type}
                        </span>
                    </div>


                    {/* ================================================== */}
                    {/* TEXT CONTENT */}
                    {/* ================================================== */}

                    {isTextual && (
                        <div className="space-y-1">
                            <label className="font-medium text-muted-foreground">
                                Text Content
                            </label>

                            <Input
                                className="h-8 text-xs"
                                value={
                                    active.text ??
                                    ""
                                }
                                placeholder="Enter text..."
                                onChange={(event) =>
                                    onChange({
                                        text:
                                            event
                                                .target
                                                .value,
                                    })
                                }
                            />
                        </div>
                    )}


                    {/* ================================================== */}
                    {/* SMART VARIABLE */}
                    {/* ================================================== */}

                    {!isShape && (
                        <div className="space-y-1">
                            <label className="font-medium text-muted-foreground">
                                Smart Variable
                            </label>

                            <select
                                value={
                                    active.variable ??
                                    ""
                                }
                                onChange={(event) => {
                                    const variable =
                                        event
                                            .target
                                            .value ||
                                        null;

                                    onChange({
                                        variable,

                                        text:
                                            getPreviewText(
                                                variable
                                            ),
                                    });
                                }}
                                className="h-8 w-full rounded-md border border-input bg-background px-2 text-xs shadow-sm focus:outline-none focus:ring-1 focus:ring-ring"
                            >
                                <option value="">
                                    None
                                </option>

                                {SMART_VARIABLES.map(
                                    (item) => (
                                        <option
                                            key={
                                                item.key
                                            }
                                            value={
                                                item.key
                                            }
                                        >
                                            {
                                                item.label
                                            }
                                        </option>
                                    )
                                )}
                            </select>
                        </div>
                    )}

                        {/* ================================================== */}
                        {/* IMAGE SOURCE */}
                        {/* ================================================== */}

                        {active.type === "image" && (
                            <div className="space-y-2 border-b pb-4">
                                <label className="font-medium text-muted-foreground">
                                    Image Source
                                </label>

                                <select
                                    value={
                                        active.imageSource ??
                                        "news"
                                    }
                                    onChange={(event) => {
                                        const source =
                                            event.target.value as
                                                | "news"
                                                | "custom";

                                        if (source === "news") {
                                            onChange({
                                                imageSource: "news",
                                                imageUrl: null,
                                            });

                                            return;
                                        }

                                        onChange({
                                            imageSource: "custom",
                                        });
                                    }}
                                    className="h-8 w-full rounded-md border border-input bg-background px-2 text-xs shadow-sm focus:outline-none focus:ring-1 focus:ring-ring"
                                >
                                    <option value="news">
                                        News Thumbnail
                                    </option>

                                    <option value="custom">
                                        Custom Image
                                    </option>
                                </select>

                                {active.imageSource === "custom" && (
                                    <div className="space-y-2">
                                        <label className="text-[11px] text-slate-500">
                                            Custom Image
                                        </label>

                                        <Input
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            className="h-9 cursor-pointer text-xs"
                                            onChange={async (event) => {
                                                const file =
                                                    event.target.files?.[0];

                                                if (!file || !active) {
                                                    return;
                                                }

                                                try {
                                                    const formData =
                                                        new FormData();

                                                    /*
                                                    * New custom image.
                                                    */
                                                    formData.append(
                                                        "image",
                                                        file
                                                    );

                                                    /*
                                                    * If the current image is already
                                                    * a custom image, send its URL to
                                                    * the backend.
                                                    *
                                                    * The backend will delete the
                                                    * previous file only after the
                                                    * new upload succeeds.
                                                    */
                                                    if (
                                                        active.imageSource ===
                                                            "custom" &&
                                                        active.imageUrl
                                                    ) {
                                                        formData.append(
                                                            "old_image",
                                                            active.imageUrl
                                                        );
                                                    }

                                                    const response =
                                                        await fetch(
                                                            route(
                                                                "admin.social-card-templates.element-image"
                                                            ),
                                                            {
                                                                method: "POST",

                                                                body: formData,

                                                                headers: {
                                                                    Accept:
                                                                        "application/json",

                                                                    "X-CSRF-TOKEN":
                                                                        document
                                                                            .querySelector(
                                                                                'meta[name="csrf-token"]'
                                                                            )
                                                                            ?.getAttribute(
                                                                                "content"
                                                                            ) || "",
                                                                },
                                                            }
                                                        );

                                                    if (!response.ok) {
                                                        let message =
                                                            "Custom image upload failed.";

                                                        try {
                                                            const errorData =
                                                                await response.json();

                                                            if (
                                                                errorData?.message
                                                            ) {
                                                                message =
                                                                    errorData.message;
                                                            }
                                                        } catch {
                                                            /*
                                                            * Ignore JSON parsing
                                                            * errors.
                                                            */
                                                        }

                                                        throw new Error(
                                                            message
                                                        );
                                                    }

                                                    const data =
                                                        await response.json();

                                                    if (!data?.url) {
                                                        throw new Error(
                                                            "Upload succeeded but no image URL was returned."
                                                        );
                                                    }

                                                    /*
                                                    * Store the newly uploaded image
                                                    * in the editor document.
                                                    */
                                                    onChange({
                                                        imageSource:
                                                            "custom",

                                                        imageUrl:
                                                            data.url,
                                                    });
                                                } catch (error) {
                                                    console.error(
                                                        "Custom image upload error:",
                                                        error
                                                    );
                                                } finally {
                                                    /*
                                                    * Allow selecting the same
                                                    * file again later.
                                                    */
                                                    event.target.value = "";
                                                }
                                            }}
                                        />

                                        {active.imageUrl && (
                                            <div className="overflow-hidden rounded-md border bg-slate-50 dark:bg-slate-900">
                                                <img
                                                    src={active.imageUrl}
                                                    alt="Custom image preview"
                                                    className="h-24 w-full object-cover"
                                                />
                                            </div>
                                        )}
                                    </div>
                                )}
                            </div>
                        )}

                    {/* ================================================== */}
                    {/* POSITION & DIMENSIONS */}
                    {/* ================================================== */}

                    <div className="space-y-1.5">
                        <label className="font-medium text-muted-foreground">
                            Position & Dimensions
                        </label>

                        <div className="grid grid-cols-2 gap-2">

                            <div className="flex items-center gap-2">
                                <span className="w-3 font-mono text-slate-400">
                                    X
                                </span>

                                <Input
                                    type="number"
                                    className="h-8 text-xs"
                                    value={
                                        active.x ??
                                        0
                                    }
                                    onChange={(event) =>
                                        handleNumberChange(
                                            "x",
                                            event
                                                .target
                                                .value
                                        )
                                    }
                                />
                            </div>

                            <div className="flex items-center gap-2">
                                <span className="w-3 font-mono text-slate-400">
                                    Y
                                </span>

                                <Input
                                    type="number"
                                    className="h-8 text-xs"
                                    value={
                                        active.y ??
                                        0
                                    }
                                    onChange={(event) =>
                                        handleNumberChange(
                                            "y",
                                            event
                                                .target
                                                .value
                                        )
                                    }
                                />
                            </div>

                            <div className="flex items-center gap-2">
                                <span className="w-3 font-mono text-slate-400">
                                    W
                                </span>

                                <Input
                                    type="number"
                                    className="h-8 text-xs"
                                    value={
                                        active.width ??
                                        0
                                    }
                                    onChange={(event) =>
                                        handleNumberChange(
                                            "width",
                                            event
                                                .target
                                                .value
                                        )
                                    }
                                />
                            </div>

                            <div className="flex items-center gap-2">
                                <span className="w-3 font-mono text-slate-400">
                                    H
                                </span>

                                <Input
                                    type="number"
                                    className="h-8 text-xs"
                                    value={
                                        active.height ??
                                        0
                                    }
                                    onChange={(event) =>
                                        handleNumberChange(
                                            "height",
                                            event
                                                .target
                                                .value
                                        )
                                    }
                                />
                            </div>

                        </div>
                    </div>


                    {/* ================================================== */}
                    {/* ELEMENT COLORS */}
                    {/* ================================================== */}

                    <div className="space-y-1.5">
                        <label className="font-medium text-muted-foreground">
                            Colors
                        </label>

                        <div className="grid grid-cols-2 gap-2">

                            <div className="space-y-1">
                                <span className="text-[11px] text-slate-500">
                                    Background
                                </span>

                                <Input
                                    type="color"
                                    className="h-8 w-full cursor-pointer p-0.5"
                                    value={sanitizeColor(
                                        active.background,
                                        "#ffffff"
                                    )}
                                    onChange={(event) =>
                                        onChange({
                                            background:
                                                event
                                                    .target
                                                    .value,
                                        })
                                    }
                                />
                            </div>

                            {isTextual && (
                                <div className="space-y-1">
                                    <span className="text-[11px] text-slate-500">
                                        Text
                                    </span>

                                    <Input
                                        type="color"
                                        className="h-8 w-full cursor-pointer p-0.5"
                                        value={sanitizeColor(
                                            active.color,
                                            "#000000"
                                        )}
                                        onChange={(event) =>
                                            onChange({
                                                color:
                                                    event
                                                        .target
                                                        .value,
                                            })
                                        }
                                    />
                                </div>
                            )}

                        </div>
                    </div>


                    {/* ================================================== */}
                    {/* TYPOGRAPHY & STYLING */}
                    {/* ================================================== */}

                    <div className="space-y-1.5">
                        <label className="font-medium text-muted-foreground">
                            Styling
                        </label>

                        <div className="grid grid-cols-2 gap-2">

                            {isTextual && (
                                <div className="space-y-1">
                                    <span className="text-[11px] text-slate-500">
                                        Font Size (px)
                                    </span>

                                    <Input
                                        type="number"
                                        className="h-8 text-xs"
                                        value={
                                            active.fontSize ??
                                            16
                                        }
                                        onChange={(event) =>
                                            handleNumberChange(
                                                "fontSize",
                                                event
                                                    .target
                                                    .value
                                            )
                                        }
                                    />
                                </div>
                            )}

                            <div className="space-y-1">
                                <span className="text-[11px] text-slate-500">
                                    Radius (px)
                                </span>

                                <Input
                                    type="number"
                                    className="h-8 text-xs"
                                    value={
                                        active.radius ??
                                        0
                                    }
                                    onChange={(event) =>
                                        handleNumberChange(
                                            "radius",
                                            event
                                                .target
                                                .value
                                        )
                                    }
                                />
                            </div>

                        </div>
                    </div>
                </>
            )}
        </div>
    );
}