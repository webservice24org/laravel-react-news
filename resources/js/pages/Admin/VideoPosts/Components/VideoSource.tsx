import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";

import type { VideoType } from "../Types";

interface Props {
    data: any;
    setData: (key: string, value: any) => void;
    errors: Record<string, string>;
}

export default function VideoSource({
    data,
    setData,
    errors,
}: Props) {
    return (
        <div className="space-y-6">

            {/* Video Type */}

            <div className="space-y-2">

                <Label>

                    Video Type

                </Label>

                <Select
                    value={data.video_type}
                    onValueChange={(value) =>
                        setData(
                            "video_type",
                            value as VideoType
                        )
                    }
                >

                    <SelectTrigger>

                        <SelectValue placeholder="Select video type" />

                    </SelectTrigger>

                    <SelectContent>

                        <SelectItem value="youtube">

                            YouTube

                        </SelectItem>

                        <SelectItem value="upload">

                            Upload

                        </SelectItem>

                        <SelectItem value="embed">

                            Embed

                        </SelectItem>

                    </SelectContent>

                </Select>

                {errors.video_type && (
                    <p className="text-sm text-destructive">
                        {errors.video_type}
                    </p>
                )}

            </div>

            {/* URL */}

            {data.video_type !== "upload" && (

                <div className="space-y-2">

                    <Label>

                        Video URL / Embed Code

                    </Label>

                    <Input
                        value={data.video_url}
                        placeholder={
                            data.video_type === "youtube"
                                ? "https://youtube.com/watch?v=..."
                                : "<iframe ...></iframe>"
                        }
                        onChange={(e) =>
                            setData(
                                "video_url",
                                e.target.value
                            )
                        }
                    />

                    {errors.video_url && (
                        <p className="text-sm text-destructive">
                            {errors.video_url}
                        </p>
                    )}

                </div>

            )}

            {/* Upload */}

            {data.video_type === "upload" && (

                <div className="space-y-2">

                    <Label>

                        Upload Video

                    </Label>

                    <Input
                        type="file"
                        accept="video/*"
                    />
                    

                    <p className="text-xs text-muted-foreground">
                        Supported: MP4, WebM, MOV
                    </p>

                    {errors.video_file && (
                        <p className="text-sm text-destructive">
                            {errors.video_file}
                        </p>
                    )}

                </div>

            )}

        </div>
    );
}