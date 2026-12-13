import { Label } from "@/components/ui/label";

import type { VideoCategory } from "../Types";

interface Props {
    categories: VideoCategory[];
    selected: number[];
    setData: (key: string, value: any) => void;
    errors: Record<string, string>;
}

export default function VideoCategories({
    categories,
    selected,
    setData,
    errors,
}: Props) {

    return (

        <div className="space-y-3">

            <Label>

                Categories

            </Label>

            <div className="max-h-64 overflow-y-auto rounded-md border bg-white">

                {categories.map((category) => {

                    const checked = selected.includes(category.id);

                    return (

                        <label
                            key={category.id}
                            className="flex cursor-pointer items-center gap-3 border-b px-4 py-2 last:border-b-0 hover:bg-muted/40"
                        >

                            <input
                                type="checkbox"
                                checked={checked}
                                onChange={(e) => {

                                    if (e.target.checked) {

                                        setData(
                                            "categories",
                                            [
                                                ...selected,
                                                category.id,
                                            ]
                                        );

                                    } else {

                                        setData(
                                            "categories",
                                            selected.filter(
                                                (id) =>
                                                    id !== category.id
                                            )
                                        );

                                    }

                                }}
                                className="h-4 w-4"
                            />

                            <span className="text-sm">

                                {category.name}

                            </span>

                        </label>

                    );

                })}

            </div>

            {errors.categories && (

                <p className="text-sm text-destructive">

                    {errors.categories}

                </p>

            )}

        </div>

    );

}