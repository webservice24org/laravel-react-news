import { useEffect, useState } from "react";

import { Button } from "@/components/ui/button";
import {

    Dialog,

    DialogContent,

    DialogHeader,

    DialogTitle,

    DialogFooter,

} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Switch } from "@/components/ui/switch";

interface Props {

    open: boolean;

    initialName?: string;

    initialSlug?: string;

    initialStatus?: boolean;
    isSaving?: boolean;

    onClose(): void;

    onSave(data: {

        name: string;

        slug: string;

        status: boolean;

    }): void;

}

export default function SaveTemplateDialog({

    open,

    initialName = "",

    initialSlug = "",

    initialStatus = true,

    onClose,

    onSave,

    isSaving = false,

}: Props) {

    const [name, setName] = useState(initialName);

    const [slug, setSlug] = useState(initialSlug);

    const [status, setStatus] = useState(initialStatus);

    useEffect(() => {

        setName(initialName);

        setSlug(initialSlug);

        setStatus(initialStatus);

    }, [

        initialName,

        initialSlug,

        initialStatus,

        open,

    ]);

    function generateSlug(value: string) {

        return value

            .toLowerCase()

            .trim()

            .replace(/\s+/g, "-")

            .replace(/[^\w-]+/g, "");

    }

    return (

        <Dialog

            open={open}

            onOpenChange={(value)=>{

                if(!value){

                    onClose();

                }

            }}

        >

            <DialogContent>

                <DialogHeader>

                    <DialogTitle>

                        Save Template

                    </DialogTitle>

                </DialogHeader>

                <div className="space-y-5">

                    <div>

                        <Label>

                            Template Name

                        </Label>

                        <Input

                            value={name}

                            onChange={(e)=>{

                                const value=e.target.value;

                                setName(value);

                                setSlug(

                                    generateSlug(value)

                                );

                            }}

                        />

                    </div>

                    <div>

                        <Label>

                            Slug

                        </Label>

                        <Input

                            value={slug}

                            onChange={(e)=>

                                setSlug(

                                    e.target.value

                                )

                            }

                        />

                    </div>

                    <div className="flex items-center justify-between">

                        <Label>

                            Published

                        </Label>

                        <Switch

                            checked={status}

                            onCheckedChange={setStatus}

                        />

                    </div>

                </div>

                <DialogFooter>

                    <Button

                        variant="outline"

                        onClick={onClose}

                    >

                        Cancel

                    </Button>

                    <Button

                        onClick={()=>{

                            onSave({

                                name,

                                slug,

                                status,

                            });

                        }}

                    >

                        Save Template

                    </Button>

                </DialogFooter>

            </DialogContent>

        </Dialog>

    );

}