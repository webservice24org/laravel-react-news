interface Props {
    featured: boolean;
    published: boolean;

    onFeaturedChange: (
        value: boolean
    ) => void;

    onPublishedChange: (
        value: boolean
    ) => void;
}

export default function VideoStatus({
    featured,
    published,
    onFeaturedChange,
    onPublishedChange,
}: Props) {
    return (
        <div className="rounded-xl border p-5 space-y-5">

            <label className="flex items-center justify-between">

                <span>Featured</span>

                <input
                    type="checkbox"
                    checked={featured}
                    onChange={(e) =>
                        onFeaturedChange(
                            e.target.checked
                        )
                    }
                />

            </label>

            <label className="flex items-center justify-between">

                <span>Published</span>

                <input
                    type="checkbox"
                    checked={published}
                    onChange={(e) =>
                        onPublishedChange(
                            e.target.checked
                        )
                    }
                />

            </label>

        </div>
    );
}