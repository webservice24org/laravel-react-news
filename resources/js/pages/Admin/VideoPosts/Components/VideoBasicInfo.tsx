import { useState } from "react";

import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";

interface Props {
    data: any;
    setData: (key: string, value: any) => void;
    errors: Record<string, string>;
}

function slugify(input: string) {

    return (input || "")
        .toLowerCase()
        .trim()
        .replace(/&/g, " and ")
        .replace(/[^a-z0-9\u0980-\u09FF]+/g, "-")
        .replace(/-+/g, "-")
        .replace(/^-|-$/g, "");

}

export default function VideoBasicInfo({
    data,
    setData,
    errors,
}: Props) {

    const [slugEdited, setSlugEdited] = useState(false);

    return (
        <div className="space-y-6">

            <div className="space-y-2">
                <Label htmlFor="title">Title</Label>

                <Input
                    id="title"
                    value={data.title}
                    placeholder="Enter video title..."
                    onChange={(e) => {

                        const title = e.target.value;

                        setData("title", title);

                        if (!slugEdited) {
                            setData("slug", slugify(title));
                        }
                    }}
                />

                {errors.title && (
                    <p className="text-sm text-destructive">
                        {errors.title}
                    </p>
                )}
            </div>

            <div className="space-y-2">
                <Label htmlFor="slug">Slug</Label>

                <Input
                    id="slug"
                    value={data.slug}
                    placeholder="video-slug"
                    onChange={(e) => {
                        setSlugEdited(true);
                        setData("slug", slugify(e.target.value));
                    }}
                />

                {errors.slug && (
                    <p className="text-sm text-destructive">
                        {errors.slug}
                    </p>
                )}
            </div>

        </div>
    );
}