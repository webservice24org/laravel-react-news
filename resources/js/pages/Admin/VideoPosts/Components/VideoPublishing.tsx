import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";

interface Props {
    data: any;
    setData: (key: string, value: any) => void;
    errors: Record<string, string>;
}

export default function VideoPublishing({
    data,
    setData,
    errors,
}: Props) {
    return (
        <div className="space-y-2">

            <Label htmlFor="published_at">

                Publish Date

            </Label>

            <Input
                id="published_at"
                type="datetime-local"
                value={data.published_at ?? ""}
                onChange={(e) =>
                    setData(
                        "published_at",
                        e.target.value
                    )
                }
            />

            {errors.published_at && (
                <p className="text-sm text-destructive">
                    {errors.published_at}
                </p>
            )}

        </div>
    );
}