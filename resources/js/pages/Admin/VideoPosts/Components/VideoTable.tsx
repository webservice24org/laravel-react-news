declare function route(name: string, params?: any): string
import { Link } from "@inertiajs/react";
import { Edit, Eye } from "lucide-react";

import { VideoPost } from "../Types";

import DeleteVideoButton from "./DeleteVideoButton";


interface Props {
    videos: VideoPost[];
}

export default function VideoTable({
    videos,
}: Props) {
    return (
        <div className="overflow-hidden rounded-xl border bg-white shadow-sm">
            <table className="min-w-full divide-y divide-gray-200">

                <thead className="bg-gray-50">

                    <tr>

                        <th className="px-4 py-3 text-left text-sm font-semibold">
                            Thumbnail
                        </th>

                        <th className="px-4 py-3 text-left text-sm font-semibold">
                            Title
                        </th>

                        <th className="px-4 py-3 text-left text-sm font-semibold">
                            Type
                        </th>

                        <th className="px-4 py-3 text-center text-sm font-semibold">
                            Views
                        </th>

                        <th className="px-4 py-3 text-center text-sm font-semibold">
                            Featured
                        </th>

                        <th className="px-4 py-3 text-center text-sm font-semibold">
                            Status
                        </th>

                        <th className="px-4 py-3 text-center text-sm font-semibold">
                            Action
                        </th>

                    </tr>

                </thead>

                <tbody className="divide-y divide-gray-100">

                    {videos.length === 0 && (

                        <tr>

                            <td
                                colSpan={7}
                                className="py-10 text-center text-gray-500"
                            >
                                No videos found.
                            </td>

                        </tr>

                    )}

                    {videos.map((video) => (

                        <tr
                            key={video.id}
                            className="hover:bg-gray-50"
                        >

                            <td className="px-4 py-3">

                                <img
                                    src={
                                        video.thumbnail
                                            ? `/storage/${video.thumbnail}`
                                            : "/images/fallback-news.jpg"
                                    }
                                    className="h-16 w-28 rounded object-cover"
                                />

                            </td>

                            <td className="px-4 py-3">

                                <div className="font-medium">

                                    {video.title}

                                </div>

                                <div className="mt-1 text-xs text-gray-500">

                                    {video.slug}

                                </div>

                            </td>

                            <td className="px-4 py-3 capitalize">

                                {video.video_type}

                            </td>

                            <td className="px-4 py-3 text-center">

                                {video.view_count}

                            </td>

                            <td className="px-4 py-3 text-center">

                                {video.is_featured ? (

                                    <span className="rounded bg-green-100 px-2 py-1 text-xs text-green-700">

                                        Yes

                                    </span>

                                ) : (

                                    <span className="rounded bg-gray-100 px-2 py-1 text-xs">

                                        No

                                    </span>

                                )}

                            </td>

                            <td className="px-4 py-3 text-center">

                                {video.status ? (

                                    <span className="rounded bg-green-100 px-2 py-1 text-xs text-green-700">

                                        Published

                                    </span>

                                ) : (

                                    <span className="rounded bg-red-100 px-2 py-1 text-xs text-red-700">

                                        Draft

                                    </span>

                                )}

                            </td>

                            <td className="px-4 py-3">

                                <div className="flex justify-center gap-2">

                                    <a
                                        href={video.video_url ?? "#"}
                                        target="_blank"
                                    >
                                        <button className="rounded border p-2 hover:bg-gray-100">

                                            <Eye size={18} />

                                        </button>
                                    </a>

                                    <Link
                                        href={route(
                                            "admin.video-posts.edit",
                                            video.id
                                        )}
                                    >
                                        <button className="rounded border p-2 hover:bg-blue-50">

                                            <Edit size={18} />

                                        </button>
                                    </Link>

                                    <DeleteVideoButton
                                        id={video.id}
                                        title={video.title}
                                    />

                                </div>

                            </td>

                        </tr>

                    ))}

                </tbody>

            </table>
        </div>
    );
}