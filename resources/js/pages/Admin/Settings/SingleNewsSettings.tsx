import { Head, useForm } from "@inertiajs/react"
import toast from "react-hot-toast"

import AppLayout from "@/layouts/app-layout"
import { BreadcrumbItem } from "@/types"

declare function route(name: string, params?: any): string

type SingleNewsLayout = "layout_1" | "layout_2"

interface Setting {
    single_news_layout?: SingleNewsLayout
    single_news_show_meta_below_header?: boolean
    single_news_show_breadcrumb?: boolean
    single_news_show_previous_next?: boolean
    single_news_show_related_news?: boolean
    single_news_show_author_card?: boolean
    single_news_show_guest_comments?: boolean
}

interface Props {
    setting?: Setting | null
}

export default function SingleNewsSettings({ setting }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        single_news_layout: setting?.single_news_layout ?? "layout_2" as SingleNewsLayout,
        single_news_show_meta_below_header: setting?.single_news_show_meta_below_header ?? true,
        single_news_show_breadcrumb: setting?.single_news_show_breadcrumb ?? false,
        single_news_show_previous_next: setting?.single_news_show_previous_next ?? false,
        single_news_show_related_news: setting?.single_news_show_related_news ?? false,
        single_news_show_author_card: setting?.single_news_show_author_card ?? false,
        single_news_show_guest_comments: setting?.single_news_show_guest_comments ?? true,
    })

    const submit = (event: React.FormEvent) => {
        event.preventDefault()

        post(route("admin.single-news-settings.update"), {
            preserveScroll: true,
            onSuccess: () => toast.success("Single news settings saved."),
            onError: () => toast.error("Could not save single news settings."),
        })
    }

    const breadcrumbs: BreadcrumbItem[] = [
        { title: "Frontend Settings", href: route("admin.frontend-settings.edit") },
        { title: "Single News Settings", href: route("admin.single-news-settings.edit") },
    ]

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Single News Settings" />

            <div className="mx-auto w-full max-w-5xl p-4 sm:p-8">
                <section className="overflow-hidden rounded-xl border bg-white shadow-sm">
                    <header className="border-b px-5 py-5 sm:px-7">
                        <h1 className="text-2xl font-bold">Single News Settings</h1>
                        <p className="mt-1 text-sm text-gray-600">
                            Choose the article layout and the sections readers can see.
                        </p>
                    </header>

                    <form onSubmit={submit} className="space-y-7 p-5 sm:p-7">
                        <fieldset>
                            <legend className="text-base font-semibold">Article layout</legend>
                            <p className="mt-1 text-sm text-gray-600">
                                Both layouts keep the article and right sidebar. Layout 1 also shows the author and article details in a left sidebar.
                            </p>

                            <div className="mt-4 grid gap-4 md:grid-cols-2">
                                <label className="flex cursor-pointer gap-3 rounded-lg border p-4 hover:bg-gray-50">
                                    <input
                                        type="radio"
                                        name="single_news_layout"
                                        value="layout_1"
                                        checked={data.single_news_layout === "layout_1"}
                                        onChange={() => setData("single_news_layout", "layout_1")}
                                        className="mt-1"
                                    />
                                    <span>
                                        <span className="block font-semibold">Layout 1 — Left details sidebar</span>
                                        <span className="mt-1 block text-sm text-gray-600">Meta sidebar, main article, and right sidebar.</span>
                                    </span>
                                </label>

                                <label className="flex cursor-pointer gap-3 rounded-lg border p-4 hover:bg-gray-50">
                                    <input
                                        type="radio"
                                        name="single_news_layout"
                                        value="layout_2"
                                        checked={data.single_news_layout === "layout_2"}
                                        onChange={() => setData("single_news_layout", "layout_2")}
                                        className="mt-1"
                                    />
                                    <span>
                                        <span className="block font-semibold">Layout 2 — Main and right sidebar</span>
                                        <span className="mt-1 block text-sm text-gray-600">Main article with the right sidebar.</span>
                                    </span>
                                </label>
                            </div>
                            {errors.single_news_layout && (
                                <p className="mt-2 text-sm text-red-600">{errors.single_news_layout}</p>
                            )}
                        </fieldset>

                        <div className="divide-y rounded-lg border">
                            <ToggleRow
                                title="Meta below headline"
                                description="Show the author, publication date, and sharing controls under the headline."
                                checked={data.single_news_show_meta_below_header}
                                error={errors.single_news_show_meta_below_header}
                                onChange={(checked) => setData("single_news_show_meta_below_header", checked)}
                            />
                            <ToggleRow
                                title="Breadcrumb"
                                description="Show the Home, category, and current article navigation above the article."
                                checked={data.single_news_show_breadcrumb}
                                error={errors.single_news_show_breadcrumb}
                                onChange={(checked) => setData("single_news_show_breadcrumb", checked)}
                            />
                            <ToggleRow
                                title="Previous and next articles"
                                description="Show links to the adjacent published articles."
                                checked={data.single_news_show_previous_next}
                                error={errors.single_news_show_previous_next}
                                onChange={(checked) => setData("single_news_show_previous_next", checked)}
                            />
                            <ToggleRow
                                title="Related news"
                                description="Show related articles after the article body."
                                checked={data.single_news_show_related_news}
                                error={errors.single_news_show_related_news}
                                onChange={(checked) => setData("single_news_show_related_news", checked)}
                            />
                            <ToggleRow
                                title="Author card below article"
                                description="Show the article author's profile card below the article body."
                                checked={data.single_news_show_author_card}
                                error={errors.single_news_show_author_card}
                                onChange={(checked) => setData("single_news_show_author_card", checked)}
                            />
                            <ToggleRow
                                title="Guest comments"
                                description="Show the public comment list and comment form below related news."
                                checked={data.single_news_show_guest_comments}
                                error={errors.single_news_show_guest_comments}
                                onChange={(checked) => setData("single_news_show_guest_comments", checked)}
                            />
                        </div>

                        <div className="flex justify-end">
                            <button
                                type="submit"
                                disabled={processing}
                                className="min-h-11 rounded-lg bg-red-600 px-5 py-2.5 font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {processing ? "Saving..." : "Save Settings"}
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </AppLayout>
    )
}

function ToggleRow({
    title,
    description,
    checked,
    error,
    onChange,
}: {
    title: string
    description: string
    checked: boolean
    error?: string
    onChange: (checked: boolean) => void
}) {
    const id = title.toLowerCase().replaceAll(" ", "-")

    return (
        <div className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div>
                <label htmlFor={id} className="font-medium">{title}</label>
                <p className="mt-1 text-sm text-gray-600">{description}</p>
                {error && <p className="mt-1 text-sm text-red-600">{error}</p>}
            </div>
            <input
                id={id}
                type="checkbox"
                role="switch"
                checked={checked}
                onChange={(event) => onChange(event.target.checked)}
                className="h-5 w-10 shrink-0 cursor-pointer accent-red-600"
            />
        </div>
    )
}
