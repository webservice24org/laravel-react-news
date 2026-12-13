import { lazy, Suspense } from "react"

import { Label } from "@/components/ui/label"
const Editor = lazy(() => import("@/components/common/Editor"))

export default function VideoDescription({ data, setData, errors }: any) {
  return (
    <div className="space-y-2">
      <Suspense fallback={<div>Loading editor...</div>}>
        <Editor
          value={data.description}
          onChange={(value: string) => setData("description", value)}
        />
      </Suspense>
      {errors.description && <p className="text-red-500">{errors.news_description}</p>}
    </div>
  )
}
