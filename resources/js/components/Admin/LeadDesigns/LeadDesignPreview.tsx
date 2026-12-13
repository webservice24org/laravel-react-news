import type { ReactNode } from 'react'

type LeadDesign = 'design-1' | 'design-2'

interface Props {
    design: LeadDesign
}

function ImagePlaceholder({
    className = '',
}: {
    className?: string
}) {
    return (
        <div
            className={`flex items-center justify-center bg-slate-200 ${className}`}
            aria-hidden="true"
        >
            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.5"
                className="h-7 w-7 text-slate-400"
            >
                <rect x="3" y="3" width="18" height="18" rx="2" />
                <circle cx="8.5" cy="8.5" r="1.5" />
                <path d="m3 17 5-5 4 4 3-3 6 6" />
            </svg>
        </div>
    )
}

function TextLines({
    lines = 2,
}: {
    lines?: number
}) {
    return (
        <div className="space-y-1.5" aria-hidden="true">
            {Array.from({ length: lines }).map((_, index) => (
                <div
                    key={index}
                    className={`h-1.5 rounded bg-slate-300 ${
                        index === lines - 1 ? 'w-3/4' : 'w-full'
                    }`}
                />
            ))}
        </div>
    )
}

function PreviewFrame({
    children,
}: {
    children: ReactNode
}) {
    return (
        <div className="w-full overflow-hidden rounded-lg border border-slate-200 bg-white p-3">
            {children}
        </div>
    )
}

function DesignOnePreview() {
    return (
        <PreviewFrame>
            <div className="grid grid-cols-3 gap-2">
                <div className="col-span-2 space-y-3">
                    <div className="grid grid-cols-2 items-center gap-2 border-b pb-3">
                        <div className="space-y-2">
                            <TextLines lines={3} />
                            <TextLines lines={2} />
                        </div>

                        <ImagePlaceholder className="aspect-video rounded" />
                    </div>

                    <div className="grid grid-cols-3 gap-2">
                        {Array.from({ length: 6 }).map((_, index) => (
                            <div key={index} className="space-y-1.5">
                                <ImagePlaceholder className="aspect-video rounded" />
                                <TextLines lines={2} />
                            </div>
                        ))}
                    </div>
                </div>

                <div className="space-y-2 border-l pl-2">
                    <div className="h-2 w-3/4 rounded bg-red-600" />

                    {Array.from({ length: 4 }).map((_, index) => (
                        <div key={index} className="flex gap-1.5 border-b pb-2">
                            <ImagePlaceholder className="aspect-square w-10 shrink-0 rounded" />
                            <div className="min-w-0 flex-1">
                                <TextLines lines={3} />
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </PreviewFrame>
    )
}

function SmallNewsPreview() {
    return (
        <div className="space-y-1.5 border-b border-slate-200 pb-2 last:border-b-0">
            <ImagePlaceholder className="aspect-video w-full rounded-sm" />
            <TextLines lines={2} />
            <TextLines lines={2} />
        </div>
    )
}

function DesignTwoPreview() {
    return (
        <PreviewFrame>
            <div className="grid grid-cols-[1fr_2fr_1fr] gap-2">
                <div className="space-y-3">
                    <SmallNewsPreview />
                    <SmallNewsPreview />
                </div>

                <div className="min-w-0 space-y-2 bg-slate-50 p-2">
                    <ImagePlaceholder className="aspect-[4/3] w-full rounded-sm" />

                    <div className="space-y-2">
                        <TextLines lines={3} />
                        <TextLines lines={2} />
                    </div>

                    <div className="bg-red-700 py-1 text-center text-[9px] font-semibold text-white">
                        সব খবর
                    </div>
                </div>

                <div className="space-y-3">
                    <SmallNewsPreview />
                    <SmallNewsPreview />
                </div>
            </div>
        </PreviewFrame>
    )
}

export default function LeadDesignPreview({ design }: Props) {
    if (design === 'design-2') {
        return <DesignTwoPreview />
    }

    return <DesignOnePreview />
}