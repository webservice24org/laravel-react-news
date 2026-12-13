declare function route(name: string, params?: any): string
import { router } from "@inertiajs/react";
import { Trash2 } from "lucide-react";
import toast from "react-hot-toast"

import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from "@/components/ui/alert-dialog";
import { Button } from "@/components/ui/button";



interface Props {
    id: number;
    title: string;
}

export default function DeleteVideoButton({
    id,
    title,
}: Props) {
    return (
        <AlertDialog>

            <AlertDialogTrigger asChild>

                <Button
                    variant="destructive"
                    size="icon"
                >
                    <Trash2 className="h-4 w-4" />
                </Button>

            </AlertDialogTrigger>

            <AlertDialogContent>

                <AlertDialogHeader>

                    <AlertDialogTitle>
                        Delete Video?
                    </AlertDialogTitle>

                    <AlertDialogDescription>
                        This will permanently delete
                        <strong> {title}</strong>
                        and its thumbnail image.
                        This action cannot be undone.
                    </AlertDialogDescription>

                </AlertDialogHeader>

                <AlertDialogFooter>

                    <AlertDialogCancel>
                        Cancel
                    </AlertDialogCancel>

                    <AlertDialogAction
                        onClick={() => {

                            router.delete(
                                route(
                                    "admin.video-posts.destroy",
                                    id
                                ),
                                {
                                    preserveScroll: true,

                                    onSuccess: () => {
                                        toast.success(
                                            "Video deleted successfully."
                                        );
                                    },

                                    onError: () => {
                                        toast.error(
                                            "Failed to delete video."
                                        );
                                    },
                                }
                            );

                        }}
                    >
                        Delete
                    </AlertDialogAction>

                </AlertDialogFooter>

            </AlertDialogContent>

        </AlertDialog>
    );
}