declare function route(name: string, params?: any): string;
import { router } from "@inertiajs/react";
import { Trash2 } from "lucide-react";
import { useState } from "react";
import { toast } from "react-hot-toast";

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

    categoryId: number;

    categoryName: string;

}

export default function DeleteButton({

    categoryId,

    categoryName,

}: Props) {

    const [processing, setProcessing] = useState(false);

    function destroy() {

        setProcessing(true);

        router.delete(

            route(
                "admin.video-categories.destroy",
                categoryId
            ),

            {

                preserveScroll: true,

                onSuccess: () => {

                    toast.success(
                        "Category deleted successfully."
                    );

                },

                onError: () => {

                    toast.error(
                        "Unable to delete category."
                    );

                },

                onFinish: () => {

                    setProcessing(false);

                },

            }

        );

    }

    return (

        <AlertDialog>

            <AlertDialogTrigger asChild>

                <Button
                    size="icon"
                    variant="destructive"
                >

                    <Trash2 className="h-4 w-4" />

                </Button>

            </AlertDialogTrigger>

            <AlertDialogContent>

                <AlertDialogHeader>

                    <AlertDialogTitle>

                        Delete Video Category?

                    </AlertDialogTitle>

                    <AlertDialogDescription>

                        You are about to delete

                        <span className="font-semibold">
                            {" "}
                            {categoryName}
                        </span>

                        .

                        <br />

                        This action cannot be undone.

                    </AlertDialogDescription>

                </AlertDialogHeader>

                <AlertDialogFooter>

                    <AlertDialogCancel>

                        Cancel

                    </AlertDialogCancel>

                    <AlertDialogAction

                        disabled={processing}

                        onClick={destroy}

                    >

                        {processing

                            ? "Deleting..."

                            : "Delete"}

                    </AlertDialogAction>

                </AlertDialogFooter>

            </AlertDialogContent>

        </AlertDialog>

    );

}