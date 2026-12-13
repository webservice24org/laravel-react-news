import { Home, Menu, Search, Facebook, Youtube } from "lucide-react";

interface HeaderDesignPreviewProps {
    design: string;
}

export default function HeaderDesignPreview({
    design,
}: HeaderDesignPreviewProps) {
    if (design === "design-1") {
        return (
            <div className="overflow-hidden rounded-md border bg-white">
                <div className="bg-red-700 px-3 py-4">
                    <div className="flex items-center justify-between gap-2">
                        <div className="rounded bg-white/15 px-2 py-1 text-xs font-bold text-white">
                            NEWS LOGO
                        </div>

                        <div className="flex items-center gap-2 text-white">
                            <Home size={14} />
                            <span className="text-[10px]">জাতীয়</span>
                            <span className="text-[10px]">রাজনীতি</span>
                            <span className="text-[10px]">আন্তর্জাতিক</span>
                            <Search size={14} />
                        </div>
                    </div>
                </div>

                <div className="flex items-center gap-2 border-t bg-red-700 px-3 py-2 text-white">
                    <Menu size={14} />
                    <span className="text-[10px]">সর্বশেষ</span>
                    <span className="text-[10px]">বাংলাদেশ</span>
                    <span className="text-[10px]">খেলাধুলা</span>
                </div>

                <div className="h-8 bg-neutral-50 dark:bg-neutral-900" />
            </div>
        );
    }

    if (design === "design-2") {
        return (
            <div className="overflow-hidden rounded-md border bg-white">
                <div className="flex items-center justify-between gap-2 px-3 py-4">
                    <span className="text-[10px] text-neutral-500">
                        বুধবার, ২৮ অক্টোবর
                    </span>

                    <div className="text-center">
                        <div className="text-sm font-black tracking-tight text-red-700">
                            NEWS LOGO
                        </div>
                        <div className="text-[9px] text-neutral-500">
                            সত্যের পথে প্রতিদিন
                        </div>
                    </div>

                    <div className="flex items-center gap-2 text-neutral-700">
                        <Facebook size={13} />
                        <Youtube size={13} />
                        <Search size={13} />
                    </div>
                </div>

                <div className="flex items-center justify-center gap-3 bg-red-700 px-3 py-3 text-white">
                    <Home size={13} />
                    <span className="text-[10px]">জাতীয়</span>
                    <span className="text-[10px]">রাজনীতি</span>
                    <span className="text-[10px]">আন্তর্জাতিক</span>
                    <span className="text-[10px]">খেলাধুলা</span>
                </div>

                <div className="h-8 bg-neutral-50 dark:bg-neutral-900" />
            </div>
        );
    }

    return (
        <div className="flex h-36 items-center justify-center rounded-md border bg-muted text-sm text-muted-foreground">
            Preview coming soon
        </div>
    );
}