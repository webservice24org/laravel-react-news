declare function route(name: string, params?: any): string
import { Head, useForm } from "@inertiajs/react";
import { CheckCircle2, LayoutTemplate, Save } from "lucide-react";

import HeaderDesignPreview from "@/components/Admin/HeaderDesigns/HeaderDesignPreview";
import AppLayout from "@/layouts/app-layout";


interface HeaderDesign {
    key: string;
    name: string;
    description: string;
}

interface HeaderDesignIndexProps {
    activeDesign: string;
    isEnabled: boolean;
    availableDesigns: HeaderDesign[];
}

export default function Index({
    activeDesign,
    isEnabled,
    availableDesigns,
}: HeaderDesignIndexProps) {
    const { data, setData, put, processing, errors, isDirty } = useForm({
        active_design: activeDesign,
        is_enabled: isEnabled,
    });

    const handleSave = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        put(route("admin.header-designs.update"), {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout>
            <Head title="Header Design Manager" />

            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-bold">
                            <LayoutTemplate className="h-6 w-6 text-red-700" />
                            Header Design Manager
                        </h1>

                        <p className="mt-1 text-sm text-muted-foreground">
                            Select which header design appears on your news website.
                        </p>
                    </div>

                    <div className="rounded-full border bg-card px-4 py-2 text-sm">
                        Active:{" "}
                        <span className="font-semibold">
                            {availableDesigns.find(
                                (design) => design.key === activeDesign
                            )?.name ?? activeDesign}
                            <span className={`ml-2 rounded-full px-2 py-0.5 text-xs font-medium ${data.is_enabled ? "bg-green-100 text-green-700" : "bg-slate-100 text-slate-600"}`}>
                                {data.is_enabled ? "Visible" : "Hidden"}
                            </span>
                        </span>
                    </div>
                </div>

                <form onSubmit={handleSave} className="space-y-6">
                    <section className="flex flex-wrap items-center justify-between gap-4 rounded-xl border bg-card p-4" aria-labelledby="header-visibility-label">
                        <div className="space-y-1">
                            <h2 id="header-visibility-label" className="font-semibold">Frontend header visibility</h2>
                            <p className="text-sm text-muted-foreground">Disable to hide the selected header on the public website. Your design selection stays saved.</p>
                        </div>
                        <div className="flex items-center gap-3">
                            <span className="text-sm font-medium" aria-live="polite">{data.is_enabled ? "Enabled" : "Disabled"}</span>
                            <button
                                type="button"
                                role="switch"
                                aria-checked={data.is_enabled}
                                aria-labelledby="header-visibility-label"
                                onClick={() => setData("is_enabled", !data.is_enabled)}
                                className={`relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700 ${data.is_enabled ? "bg-green-600" : "bg-slate-400"}`}
                            >
                                <span className={`inline-block h-5 w-5 rounded-full bg-white shadow transition-transform ${data.is_enabled ? "translate-x-6" : "translate-x-1"}`} />
                            </button>
                        </div>
                    </section>
                    {errors.is_enabled && <p role="alert" className="text-sm text-red-600">{errors.is_enabled}</p>}

                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        {availableDesigns.map((design) => {
                            const selected = data.active_design === design.key;
                            const active = activeDesign === design.key;

                            return (
                                <button
                                    key={design.key}
                                    type="button"
                                    onClick={() =>
                                        setData("active_design", design.key)
                                    }
                                    aria-pressed={selected}
                                    className={`group rounded-xl border-2 bg-card p-4 text-left transition-all hover:shadow-md ${
                                        selected
                                            ? "border-red-700 ring-2 ring-red-700/10"
                                            : "border-border hover:border-red-300"
                                    }`}
                                >
                                    <div className="mb-4 flex items-center justify-between gap-3">
                                        <div className="flex items-center gap-2">
                                            <span className="text-lg font-semibold">
                                                {design.name}
                                            </span>

                                            {active && (
                                                <span className="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700">
                                                    Active
                                                </span>
                                            )}
                                        </div>

                                        <CheckCircle2
                                            className={`h-6 w-6 ${
                                                selected
                                                    ? "text-red-700"
                                                    : "text-muted-foreground/30"
                                            }`}
                                        />
                                    </div>

                                    <HeaderDesignPreview design={design.key} />

                                    <p className="mt-4 text-sm text-muted-foreground">
                                        {design.description}
                                    </p>

                                    <p className="mt-3 text-sm font-medium">
                                        {selected ? "Selected" : "Click to select"}
                                    </p>
                                </button>
                            );
                        })}
                    </div>

                    {errors.active_design && (
                        <p role="alert" className="text-sm text-red-600">
                            {errors.active_design}
                        </p>
                    )}

                    <div className="flex flex-wrap items-center justify-between gap-4 rounded-xl border bg-card p-4">
                        <p className="text-sm text-muted-foreground">
                            {isDirty
                                ? "You have unsaved header design or visibility changes."
                                : "Your header design and visibility settings are up to date."}
                        </p>

                        <button
                            type="submit"
                            disabled={processing || !isDirty}
                            className="inline-flex items-center gap-2 rounded-lg bg-red-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-800 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <Save className="h-4 w-4" />
                            {processing ? "Saving..." : "Save Changes"}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}