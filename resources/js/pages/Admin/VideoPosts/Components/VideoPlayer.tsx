interface Props {
    type: "youtube" | "upload" | "embed";
    url?: string;
}

export default function VideoPlayer({
    type,
    url,
}: Props) {
    if (!url) return null;

    if (type === "youtube") {

        const id =
            url.match(
                /(?:youtube\.com.*v=|youtu\.be\/)([^&]+)/,
            )?.[1];

        if (!id) return null;

        return (
            <iframe
                className="aspect-video w-full rounded-xl"
                src={`https://www.youtube.com/embed/${id}`}
                allowFullScreen
            />
        );
    }

    if (type === "upload") {
        return (
            <video
                controls
                className="w-full rounded-xl"
            >
                <source src={url} />
            </video>
        );
    }

    return (
        <div
            dangerouslySetInnerHTML={{
                __html: url,
            }}
        />
    );
}