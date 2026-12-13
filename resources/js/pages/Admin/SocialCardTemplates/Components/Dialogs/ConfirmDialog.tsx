import { AlertTriangle } from "lucide-react";

import { Button } from "@/components/ui/button";
import {
Dialog,
DialogContent,
DialogDescription,
DialogFooter,
DialogHeader,
DialogTitle,
} from "@/components/ui/dialog";

interface ConfirmDialogProps {
open: boolean;
title: string;
description: string;
confirmLabel?: string;
cancelLabel?: string;
destructive?: boolean;
loading?: boolean;
onConfirm: () => void;
onCancel: () => void;
contentClassName?: string;
onCloseAutoFocus?: (event: Event) => void;
}

export default function ConfirmDialog({
open,
title,
description,
confirmLabel = "Confirm",
cancelLabel = "Cancel",
destructive = false,
loading = false,
onConfirm,
onCancel,
contentClassName,
onCloseAutoFocus,
}: ConfirmDialogProps) {
return (
<Dialog
    open={open}
    onOpenChange={(value) => {
    if (!value && !loading) {
    onCancel();
    }
    }}
    > 
    <DialogContent className={["sm:max-w-md", contentClassName].filter(Boolean).join(" ")} onCloseAutoFocus={onCloseAutoFocus}> 
        <DialogHeader> 
            <div className="flex items-center gap-3">
                <div className="flex h-9 w-9 items-center justify-center rounded-full bg-amber-100 dark:bg-amber-950"> 
                    <AlertTriangle className="h-4 w-4 text-amber-600 dark:text-amber-400" /> 
                </div>

                <DialogTitle>
                    {title}
                </DialogTitle>
            </div>

            <DialogDescription className="pt-2">
                {description}
            </DialogDescription>
        </DialogHeader>

        <DialogFooter>
            <Button
                type="button"
                variant="outline"
                disabled={loading}
                onClick={onCancel}
            >
                {cancelLabel}
            </Button>

            <Button
                type="button"
                variant={
                    destructive
                        ? "destructive"
                        : "default"
                }
                disabled={loading}
                onClick={onConfirm}
            >
                {loading
                ? "Please wait..."
                : confirmLabel}
            </Button>
        </DialogFooter>
    </DialogContent>
</Dialog>
);


}
