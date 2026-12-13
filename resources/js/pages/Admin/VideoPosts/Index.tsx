declare function route(name: string, params?: any): string
import { Head, Link } from "@inertiajs/react";

import AppLayout from "@/layouts/app-layout"

import VideoTable from "./Components/VideoTable";
import { PaginatedVideos } from "./Types";

interface Props {
    videos: PaginatedVideos;
}

export default function Index({
    videos,
}: Props) {
    return (
        <AppLayout>

            <Head title="Video Posts" />

            <div className="p-6 space-y-4">

                <div className="flex items-center justify-between">

                    <div>

                        <h1 className="text-3xl font-bold">

                            Video Posts

                        </h1>

                        <p className="text-gray-500">

                            Manage all videos

                        </p>

                    </div>

                    <Link
                        href={route("admin.video-posts.create")}
                        className="rounded-lg bg-red-600 px-5 py-2 text-white hover:bg-red-700"
                    >
                        Add Video
                    </Link>

                </div>

                <VideoTable
                    videos={videos.data}
                />

            </div>

        </AppLayout>
    );
}