declare function route(name: string, params?: any): string;

import { useForm } from "@inertiajs/react";
import { FormEvent } from "react";
import toast from "react-hot-toast";

import MediaUploader from "@/components/Admin/Media/MediaUploader";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";

import type {
    VideoPost,
    VideoCategory,
    VideoType,
} from "../Types";

import VideoBasicInfo from "./VideoBasicInfo";
import VideoCategories from "./VideoCategories";
import VideoDescription from "./VideoDescription";
import VideoPlayer from "./VideoPlayer";
import VideoPublishing from "./VideoPublishing";
import VideoSource from "./VideoSource";
import VideoStatus from "./VideoStatus";


interface Props {
    mode: "create" | "edit";
    video?: VideoPost;
    categories: VideoCategory[];
}


export default function VideoForm({
    mode,
    video,
    categories,
}: Props) {

    const {
        data,
        setData,
        post,
        processing,
        errors,
    } = useForm({

        title: video?.title ?? "",

        slug: video?.slug ?? "",

        categories:
            video?.categories?.map((category) => category.id) ?? [],

        video_type:
            (video?.video_type ?? "youtube") as VideoType,

        video_url: video?.video_url ?? "",

        description: video?.description ?? "",

        thumbnail: null as File | null,

        status: video?.status ?? true,

        is_featured: video?.is_featured ?? false,

        published_at: video?.published_at ?? "",

        _method: "",
    });

    function submit(e: FormEvent) {

        e.preventDefault();

        if (mode === "create") {

            post(route("admin.video-posts.store"), {

                forceFormData: true,

                onSuccess: () => {
                    toast.success("Video added successfully!");
                },

                onError: () => {
                    toast.error("Failed to add video.");
                },

            });

            return;
        }

        setData("_method", "put");

        post(route("admin.video-posts.update", video!.id), {

            forceFormData: true,

            onSuccess: () => {
                toast.success("Video updated successfully!");
            },

            onError: () => {
                toast.error("Failed to update video.");
            },

        });
    }

    return (

        <div className="mx-auto max-w-7xl">

            <form
                onSubmit={submit}
                className="grid grid-cols-12 gap-6"
            >

                {/* LEFT */}

                <Card className="col-span-12 lg:col-span-8">

                    <CardContent className="space-y-8 p-6">

                        <VideoBasicInfo
                            data={data}
                            setData={setData}
                            errors={errors}
                        />

                        <VideoSource
                            data={data}
                            setData={setData}
                            errors={errors}
                        />

                        <div>

                            <label className="mb-2 block font-medium">
                                Description
                            </label>

                            <VideoDescription
                                data={data}
                                setData={setData}
                                errors={errors}
                            />

                        </div>

                    </CardContent>

                </Card>

                {/* RIGHT */}

                <Card className="col-span-12 lg:col-span-4">

                    <CardContent className="space-y-8 p-6">

                        <VideoCategories
                            categories={categories}
                            selected={data.categories}
                            setData={setData}
                            errors={errors}
                        />

                        <VideoPublishing
                            data={data}
                            setData={setData}
                            errors={errors}
                        />

                        <MediaUploader
                            value={data.thumbnail}
                            existingImage={video?.thumbnail}
                            onChange={(file) =>
                                setData("thumbnail", file)
                            }
                        />

                        <div className="mt-6">

                            <VideoPlayer
                                type={data.video_type}
                                url={data.video_url}
                            />

                        </div>

                        <div className="mt-6">

                            <VideoStatus
                                featured={data.is_featured}
                                published={data.status}
                                onFeaturedChange={(value) =>
                                    setData("is_featured", value)
                                }
                                onPublishedChange={(value) =>
                                    setData("status", value)
                                }
                            />

                        </div>

                        <Button
                            type="submit"
                            disabled={processing}
                            className="w-full"
                        >

                            {processing
                                ? "Saving..."
                                : mode === "create"
                                    ? "Create Video"
                                    : "Update Video"}

                        </Button>

                    </CardContent>

                </Card>

            </form>

        </div>

    );
}