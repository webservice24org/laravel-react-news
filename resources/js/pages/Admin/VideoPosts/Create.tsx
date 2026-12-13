import { Head } from "@inertiajs/react";

import AppLayout from "@/layouts/app-layout";

import VideoForm from "./Components/VideoForm";
import type { VideoCategory } from "./Types";

interface Props {
    categories: VideoCategory[];
}

export default function Create({
    categories,
}: Props) {

    return (

        <AppLayout>

            <Head title="Create Video" />

            <div className="p-6">

                <VideoForm
                    mode="create"
                    categories={categories}
                />

            </div>

        </AppLayout>

    );

}