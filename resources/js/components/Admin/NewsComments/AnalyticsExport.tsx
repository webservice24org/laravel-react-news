
import { Download, FileSpreadsheet } from 'lucide-react'
import { useState } from 'react'

import { analyticsQuery } from './analyticsQuery'

import type {
    AnalyticsFilterValues,
} from './AnalyticsFilters'

type ReportType =
    | 'summary'
    | 'submissions'
    | 'moderations'
    | 'moderators'
    | 'articles'
    | 'comparison'

interface Props {
    filters: AnalyticsFilterValues
    exportUrl: string
}

const reports: {
    value: ReportType
    label: string
}[] = [
    { value: 'summary', label: 'সারসংক্ষেপ' },
    { value: 'submissions', label: 'মন্তব্য জমার প্রবণতা' },
    { value: 'moderations', label: 'মডারেশন প্রবণতা' },
    { value: 'moderators', label: 'মডারেটর কার্যক্রম' },
    { value: 'articles', label: 'সংবাদ র‍্যাঙ্কিং' },
    { value: 'comparison', label: 'পূর্ববর্তী সময়ের তুলনা' },
]

export default function AnalyticsExport({
    filters,
    exportUrl,
}: Props) {
    const [report, setReport] =
        useState<ReportType>('summary')

    const download = () => {
        if (report === 'comparison' && !filters.compare) {
            return
        }

        const params = new URLSearchParams()
        Object.entries(analyticsQuery(filters)).forEach(([key, value]) => {
            params.set(key, String(value))
        })
        params.set('report', report)

        const separator = exportUrl.includes('?')
            ? '&'
            : '?'

        window.location.assign(
            `${exportUrl}${separator}${params.toString()}`,
        )
    }

    return (
        <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div className="mb-5 flex items-start gap-3">
                <div className="rounded-lg bg-emerald-50 p-3 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                    <FileSpreadsheet className="h-5 w-5" />
                </div>

                <div>
                    <h2 className="text-lg font-semibold text-gray-900 dark:text-white">
                        অ্যানালিটিক্স রিপোর্ট এক্সপোর্ট
                    </h2>

                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        নির্বাচিত ফিল্টার অনুযায়ী CSV রিপোর্ট ডাউনলোড করুন।
                    </p>
                </div>
            </div>

            <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div className="min-w-0 flex-1">
                    <label
                        htmlFor="analytics-export-report"
                        className="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
                    >
                        রিপোর্টের ধরন
                    </label>

                    <select
                        id="analytics-export-report"
                        value={report}
                        onChange={(event) =>
                            setReport(
                                event.target.value as ReportType,
                            )
                        }
                        className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                    >
                        {reports.map((item) => (
                            <option
                                key={item.value}
                                value={item.value}
                                disabled={item.value === 'comparison' && !filters.compare}
                            >
                                {item.label}
                            </option>
                        ))}
                    </select>
                </div>

                <button
                    type="button"
                    onClick={download}
                    disabled={report === 'comparison' && !filters.compare}
                    className="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus:ring-2 focus:ring-indigo-300"
                >
                    <Download className="h-4 w-4" />
                    CSV ডাউনলোড
                </button>
            </div>

            {!filters.compare && (
                <p className="mt-3 text-xs text-amber-700 dark:text-amber-300">
                    তুলনামূলক CSV পেতে প্রথমে অ্যানালিটিক্স ফিল্টারে তুলনা চালু করুন।
                </p>
            )}

            <p className="mt-4 text-xs text-gray-500 dark:text-gray-400">
                UTF-8 CSV ফাইল। বাংলা লেখা Excel-এ পড়ার উপযোগী।
            </p>
        </section>
    )
}
