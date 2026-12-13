export default function ImageElement() {
    return (
        <div className="flex h-full w-full flex-col items-center justify-center bg-gray-100 text-gray-500">
            <svg
                className="mb-2 h-10 w-10"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth={1.5}
                    d="M4 16l4-4 4 4 8-8"
                />
            </svg>
            <span className="text-xs">Featured Image</span>
        </div>
    );
}