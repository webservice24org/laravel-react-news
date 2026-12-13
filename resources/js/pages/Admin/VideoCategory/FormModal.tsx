declare function route(name: string, params?: any): string
import { useForm } from "@inertiajs/react";
import { useEffect, useRef } from "react";
import { toast } from "react-hot-toast";

import { Button } from "@/components/ui/button"
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Switch } from "@/components/ui/switch"


function slugify(input: string) {
  return (input || "")
    .toLowerCase()
    .trim()
    .replace(/&/g, " and ")
    .replace(/[^a-z0-9\u0980-\u09FF]+/g, "-") // keep Bangla too
    .replace(/-+/g, "-")
    .replace(/^-|-$/g, "")
}

interface VideoCategory {

    id: number;

    name: string;

    slug: string;

    icon: string | null;

    description: string | null;

    sort_order: number;

    status: boolean;

}

interface Props {

    open: boolean;

    onClose: () => void;

    category: VideoCategory | null;

}

export default function FormModal({

    open,

    onClose,

    category,

}: Props) {

    const lastAutoSlugRef = useRef("");

    const {

        data,

        setData,

        post,

        processing,

        errors,

        reset,

        clearErrors,

    } = useForm({

        name: "",

        slug: "",

        icon: "",

        description: "",

        sort_order: 0,

        status: true,
        _method: "",

    });

    /*
    |--------------------------------------------------------------------------
    | Load Edit Data
    |--------------------------------------------------------------------------
    */

    useEffect(() => {

        if (category) {

            setData({

                name: category.name,

                slug: category.slug,

                icon: category.icon ?? "",

                description: category.description ?? "",

                sort_order: category.sort_order,

                status: category.status,

            });

            lastAutoSlugRef.current = category.slug;

            return;

        }

        reset();

        setData({

            name: "",

            slug: "",

            icon: "",

            description: "",

            sort_order: 0,

            status: true,

        });

        lastAutoSlugRef.current = "";

        clearErrors();

    }, [category, open]);

    /*
    |--------------------------------------------------------------------------
    | Auto Slug
    |--------------------------------------------------------------------------
    */

    useEffect(() => {

        const generated = slugify(data.name);

        if (

            data.slug === "" ||

            data.slug === lastAutoSlugRef.current

        ) {

            lastAutoSlugRef.current = generated;

            setData("slug", generated);

        }

    }, [data.name]);

    /*
    |--------------------------------------------------------------------------
    | Manual Slug
    |--------------------------------------------------------------------------
    */

    function handleSlugChange(value: string) {

        lastAutoSlugRef.current = value;

        setData("slug", slugify(value));

    }

    /*
    |--------------------------------------------------------------------------
    | Submit
    |--------------------------------------------------------------------------
    */

    function submit(e: React.FormEvent) {

        e.preventDefault();

        /*
        |--------------------------------------------------------------------------
        | Create
        |--------------------------------------------------------------------------
        */

        if (!category) {

            post(

                route("admin.video-categories.store"),

                {

                    preserveScroll: true,

                    onSuccess: () => {

                        toast.success(

                            "Category created."

                        );

                        onClose();

                    },

                    onError: () => {

                        toast.error(

                            "Unable to create category."

                        );

                    },

                }

            );

            return;

        }

        /*
        |--------------------------------------------------------------------------
        | Update
        |--------------------------------------------------------------------------
        */
       setData("_method", "put");

        post(

            route(

                "admin.video-categories.update",

                category.id

            ),

            {

                

                preserveScroll: true,

                onSuccess: () => {

                    toast.success(

                        "Category updated."

                    );

                    onClose();

                },

                onError: () => {

                    toast.error(

                        "Unable to update category."

                    );

                },

            }

        );

    }

    return (

        <Dialog

            open={open}

            onOpenChange={onClose}

        >

            <DialogContent className="sm:max-w-2xl">

                <DialogHeader>

                    <DialogTitle>

                        {category

                            ? "Edit Video Category"

                            : "Create Video Category"}

                    </DialogTitle>

                </DialogHeader>

                <form

                    onSubmit={submit}

                    className="space-y-6"

                >

                    <div className="grid grid-cols-2 gap-4">

                        <div className="space-y-2">

                            <Label className="text-sm font-medium">
                                Category Name
                            </Label>

                            <Input
                                value={data.name}
                                onChange={(e) =>
                                    setData("name", e.target.value)
                                }
                                placeholder="Category name"
                            />

                            {errors.name && (
                                <p className="text-sm text-red-500">
                                    {errors.name}
                                </p>
                            )}

                        </div>

                        <div className="space-y-2">

                            <Label className="text-sm font-medium">
                                Slug
                            </Label>

                            <Input
                                value={data.slug}
                                onChange={(e) =>
                                    handleSlugChange(e.target.value)
                                }
                                placeholder="category-slug"
                            />

                            {errors.slug && (
                                <p className="text-sm text-red-500">
                                    {errors.slug}
                                </p>
                            )}

                        </div>

                    </div>

                    {/* Icon + Sort */}
                    <div className="grid grid-cols-2 gap-4">

                        <div className="space-y-2">

                            <Label className="text-sm font-medium">
                                Icon
                            </Label>

                            <Input
                                value={data.icon}
                                onChange={(e) =>
                                    setData("icon", e.target.value)
                                }
                                placeholder="ri-video-line"
                            />

                            <p className="text-xs text-muted-foreground">
                                Optional icon class.
                            </p>

                            {errors.icon && (
                                <p className="text-sm text-red-500">
                                    {errors.icon}
                                </p>
                            )}

                        </div>

                        <div className="space-y-2">

                            <Label className="text-sm font-medium">
                                Sort Order
                            </Label>

                            <Input
                                type="number"
                                value={data.sort_order}
                                onChange={(e) =>
                                    setData(
                                        "sort_order",
                                        Number(e.target.value)
                                    )
                                }
                            />

                            {errors.sort_order && (
                                <p className="text-sm text-red-500">
                                    {errors.sort_order}
                                </p>
                            )}

                        </div>

                    </div>

                    {/* Description */}

                    <div className="space-y-2">

                        <Label className="text-sm font-medium">
                            Description
                        </Label>

                        <textarea
                            rows={4}
                            value={data.description}
                            onChange={(e) =>
                                setData(
                                    "description",
                                    e.target.value
                                )
                            }
                            className="w-full rounded-md border p-3"
                            placeholder="Category description..."
                        />

                        {errors.description && (
                            <p className="text-sm text-red-500">
                                {errors.description}
                            </p>
                        )}

                    </div>

                    {/* Status */}

                    <div className="flex items-center justify-between rounded-lg border p-4">

                        <div>

                            <h4 className="font-medium">

                                Active

                            </h4>

                            <p className="text-sm text-muted-foreground">

                                Enable this category.

                            </p>

                        </div>

                        <Switch
                            checked={data.status}
                            onCheckedChange={(checked) =>
                                setData("status", checked)
                            }
                        />

                    </div>

                    {/* Footer */}

                    <div className="flex justify-end gap-3 border-t pt-5">

                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Cancel
                        </Button>

                        <Button
                            type="submit"
                            disabled={processing}
                        >
                            {processing
                                ? "Saving..."
                                : category
                                ? "Update Category"
                                : "Create Category"}
                        </Button>

                    </div>

                </form>

            </DialogContent>

        </Dialog>

    );

}