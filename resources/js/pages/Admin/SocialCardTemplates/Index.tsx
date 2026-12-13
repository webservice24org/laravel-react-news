declare function route(
    name: string,
    params?: any
): string;

import { Link } from "@inertiajs/react";
import { Trash2 } from "lucide-react";
import { useState } from "react";
import { toast } from "react-hot-toast";

import { Button } from "@/components/ui/button";
import AppLayout from "@/layouts/app-layout";

import ConfirmDialog from "./Components/Dialogs/ConfirmDialog";
import { deleteTemplate } from "./services/templateRepository";

interface Template {
    id: number;
    name: string;
    slug: string;
}

interface Props {
    templates: Template[];
}

export default function Index({
    templates,
}: Props) {
    const [deleteId, setDeleteId] =
        useState<number | null>(null);

    const [isDeleting, setIsDeleting] =
        useState(false);

    const deleteTemplateItem = templates.find(
        (template) =>
            template.id === deleteId
    );

    const openDeleteDialog = (id: number) => {
        if (isDeleting) {
            return;
        }

        setDeleteId(id);
    };

    const closeDeleteDialog = () => {
        if (isDeleting) {
            return;
        }

        setDeleteId(null);
    };

    const handleDelete = () => {
        if (!deleteId || isDeleting) {
            return;
        }

        setIsDeleting(true);

        deleteTemplate(deleteId, {
            onSuccess: () => {
                toast.success(
                    "Template deleted successfully."
                );

                setDeleteId(null);
            },

            onError: () => {
                toast.error(
                    "Failed to delete template."
                );
            },

            onFinish: () => {
                setIsDeleting(false);
            },
        });
    };

    return (
        <AppLayout>
            <div className="p-6">
                {/* Header */}
                <div className="mb-6 flex items-center justify-between">
                    <h1 className="text-3xl font-bold">
                        Social Card Templates
                    </h1>

                    <Link
                        href={route(
                            "admin.social-card-templates.create"
                        )}
                        className="rounded-md bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700"
                    >
                        New Template
                    </Link>
                </div>

                {/* Template table */}
                <div className="overflow-hidden rounded-lg border">
                    <table className="w-full">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="p-4 text-left font-semibold">
                                    Name
                                </th>

                                <th className="p-4 text-left font-semibold">
                                    Slug
                                </th>

                                <th className="p-4 text-left font-semibold">
                                    Actions
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            {templates.length > 0 ? (
                                templates.map(
                                    (template) => (
                                        <tr
                                            key={
                                                template.id
                                            }
                                            className="border-t"
                                        >
                                            <td className="p-4">
                                                {
                                                    template.name
                                                }
                                            </td>

                                            <td className="p-4 text-muted-foreground">
                                                {
                                                    template.slug
                                                }
                                            </td>

                                            <td className="p-4">
                                                <div className="flex items-center gap-3">
                                                    {/* Builder */}
                                                    <Link
                                                        href={route(
                                                            "admin.social-card-templates.edit",
                                                            template.id
                                                        )}
                                                        className="text-blue-600 hover:text-blue-800 hover:underline"
                                                    >
                                                        Builder
                                                    </Link>

                                                    {/* Delete */}
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        className="text-destructive hover:text-destructive"
                                                        disabled={
                                                            isDeleting
                                                        }
                                                        onClick={() =>
                                                            openDeleteDialog(
                                                                template.id
                                                            )
                                                        }
                                                    >
                                                        <Trash2 className="mr-1.5 h-4 w-4" />

                                                        Delete
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    )
                                )
                            ) : (
                                <tr>
                                    <td
                                        colSpan={3}
                                        className="p-8 text-center text-muted-foreground"
                                    >
                                        No social card
                                        templates found.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            {/* Delete confirmation */}
            <ConfirmDialog
                open={deleteId !== null}
                title="Delete Template"
                description={
                    deleteTemplateItem
                        ? `Are you sure you want to delete "${deleteTemplateItem.name}"? This action cannot be undone.`
                        : "Are you sure you want to delete this template? This action cannot be undone."
                }
                confirmLabel="Delete"
                cancelLabel="Cancel"
                loading={isDeleting}
                onCancel={
                    closeDeleteDialog
                }
                onConfirm={handleDelete}
            />
        </AppLayout>
    );
}