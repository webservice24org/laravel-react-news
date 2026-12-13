import { Head } from "@inertiajs/react";

import AppLayout from "@/layouts/app-layout";

import VideoForm from "./Components/VideoForm";
import type {
    VideoPost,
    VideoCategory,
} from "./Types";

interface Props {
    video: VideoPost;
    categories: VideoCategory[];
}

export default function Edit({
    video,
    categories,
}: Props) {

    return (

        <AppLayout>

            <Head title="Edit Video" />

            <div className="p-6">

                <VideoForm
                    mode="edit"
                    video={video}
                    categories={categories}
                />

            </div>

        </AppLayout>

    );

}