import { Head, router, usePage } from '@inertiajs/react'
import { useState } from 'react'

import LeadDesignPreview from '@/components/Admin/LeadDesigns/LeadDesignPreview'
import AppLayout from "@/layouts/app-layout";


type LeadDesign = 'design-1' | 'design-2'

interface DesignOption {
    value: LeadDesign
    label: string
    description: string
}

interface Props {
    activeDesign: LeadDesign
    availableDesigns: DesignOption[]
}

export default function Index({
    activeDesign,
    availableDesigns,
}: Props) {
    const [selectedDesign, setSelectedDesign] =
        useState<LeadDesign>(activeDesign)

    const [saving, setSaving] = useState(false)

    const page = usePage()

    const flash = (
        page.props.flash as
            | { success?: string }
            | undefined
    )?.success

    const hasChanges = selectedDesign !== activeDesign

    function saveDesign() {
        if (!hasChanges || saving) {
            return
        }

        router.put(
            '/admin/lead-designs',
            {
                active_design: selectedDesign,
            },
            {
                preserveScroll: true,

                onStart: () => setSaving(true),

                onFinish: () => setSaving(false),
            },
        )
    }

    return (
        <AppLayout>
            <Head title="Lead News Design Manager" />

            <div className="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">
                            Lead News Design Manager
                        </h1>

                        <p className="mt-1 text-sm text-slate-500">
                            Choose how the featured news section appears on
                            your homepage.
                        </p>
                    </div>

                    <div className="flex items-center gap-2">
                        <span className="text-sm text-slate-500">
                            Active design:
                        </span>

                        <span className="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                            {activeDesign === 'design-1'
                                ? 'Design 1'
                                : 'Design 2'}
                        </span>
                    </div>
                </div>

                {flash && (
                    <div
                        role="status"
                        className="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
                    >
                        {flash}
                    </div>
                )}

                <div className="grid grid-cols-1 gap-6 xl:grid-cols-2">
                    {availableDesigns.map((design) => {
                        const selected =
                            selectedDesign === design.value

                        const active =
                            activeDesign === design.value

                        return (
                            <button
                                key={design.value}
                                type="button"
                                onClick={() =>
                                    setSelectedDesign(design.value)
                                }
                                aria-pressed={selected}
                                className={`w-full rounded-2xl border-2 bg-white p-5 text-left shadow-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 ${
                                    selected
                                        ? 'border-red-600 ring-2 ring-red-100'
                                        : 'border-slate-200 hover:border-slate-300'
                                }`}
                            >
                                <div className="mb-4 flex items-start justify-between gap-3">
                                    <div>
                                        <h2 className="text-lg font-bold text-slate-900">
                                            {design.label}
                                        </h2>

                                        <p className="mt-1 text-sm leading-6 text-slate-500">
                                            {design.description}
                                        </p>
                                    </div>

                                    <div
                                        className={`flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2 ${
                                            selected
                                                ? 'border-red-600 bg-red-600 text-white'
                                                : 'border-slate-300'
                                        }`}
                                        aria-hidden="true"
                                    >
                                        {selected && (
                                            <svg
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="3"
                                                className="h-4 w-4"
                                            >
                                                <path
                                                    strokeLinecap="round"
                                                    strokeLinejoin="round"
                                                    d="m5 12 4 4L19 6"
                                                />
                                            </svg>
                                        )}
                                    </div>
                                </div>

                                <LeadDesignPreview
                                    design={design.value}
                                />

                                <div className="mt-4 flex items-center justify-between gap-2">
                                    <span className="text-xs font-medium text-slate-500">
                                        {design.value === 'design-1'
                                            ? 'Classic lead layout'
                                            : 'Three-column editorial layout'}
                                    </span>

                                    {active && (
                                        <span className="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                            Currently Active
                                        </span>
                                    )}
                                </div>
                            </button>
                        )
                    })}
                </div>

                <div className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 className="font-semibold text-slate-900">
                            Save your selection
                        </h3>

                        <p className="mt-1 text-sm text-slate-500">
                            The selected design will be used on the
                            homepage after the frontend integration
                            is completed.
                        </p>
                    </div>

                    <button
                        type="button"
                        onClick={saveDesign}
                        disabled={!hasChanges || saving}
                        className="inline-flex items-center justify-center rounded-lg bg-red-700 px-6 py-3 text-sm font-semibold text-white transition hover:bg-red-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {saving ? 'Saving...' : 'Save Design'}
                    </button>
                </div>
            </div>
        </AppLayout>
    )
}