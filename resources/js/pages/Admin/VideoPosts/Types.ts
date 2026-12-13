export type VideoType = "youtube" | "upload" | "embed";

export interface VideoCategory {
    id: number;
    name: string;
    slug: string;

    pivot?: {
        video_post_id: number;
        video_category_id: number;
    };
}

export interface VideoPost {
    id: number;
    title: string;
    slug: string;

    thumbnail: string | null;

    video_type: VideoType;

    video_url: string | null;

    description: string | null;

    view_count: number;

    is_featured: boolean;

    status: boolean;

    published_at: string | null;

    created_at: string;

    categories: VideoCategory[];
}

export interface PaginatedVideos {
    data: VideoPost[];
    current_page: number;
    last_page: number;
    total: number;
}