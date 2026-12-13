declare function route(name: string, params?: any): string

import { useForm } from "@inertiajs/react"
import { FormEvent, useState } from "react"
import toast from "react-hot-toast"

import CheckboxGroup from "@/components/Admin/Advertisement/checkbox-group"
import { Button } from "@/components/ui/button"
import { Card, CardHeader, CardTitle, CardContent } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Switch } from "@/components/ui/switch"
import { Textarea } from "@/components/ui/textarea"
import AppLayout from "@/layouts/app-layout"
import { BreadcrumbItem } from "@/types"

interface PlacementChoice { key: string; label: string; layout: string; available: boolean }

interface AssignProps {
  placementChoices: PlacementChoice[]
  categories: { id: number; name: string }[]
  subCategories: { id: number; name: string; category_id: number }[]
}


export default function Assign({ categories, subCategories, placementChoices }: AssignProps) {

  const [preview,setPreview] = useState<string | null>(null)

  const { data,setData,post,processing,errors } = useForm({
    ad_name: "",
    ad_url: "",
    ad_image: null as File | null,
    ad_code: "",
    is_global:false,
    status:true,
    categories: [] as number[],
    sub_categories: [] as number[],
  })

  const handleImage = (e:any)=>{
    const file = e.target.files[0]
    setData("ad_image",file)

    if(file){
      setPreview(URL.createObjectURL(file))
    }
  }

  const submit = (e:FormEvent)=>{
    e.preventDefault()

    post(route("admin.advertisements.store"), {
        forceFormData: true,
        onSuccess: () => toast.success("Advertisement created successfully")
    })
  }

  const breadcrumbs:BreadcrumbItem[] = [
    {title:"Advertisements",href:"/admin/ads"}
  ]

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <div className="max-w-7xl p-10">

        <Card>
          <CardHeader>
            <CardTitle>Create Advertisement</CardTitle>
          </CardHeader>

          <CardContent>

            <form onSubmit={submit} className="space-y-6">

              {/* Ad Position */}
              <div>
                <label className="text-sm font-medium">Ad Position</label>

                <select
                className="w-full border rounded-md p-2 mt-2"
                value={data.ad_name}
                onChange={(e)=>setData("ad_name",e.target.value)}
                >
                  <option value="">Select Position</option>

                  {['legacy', 'magazine'].map(layout => (
                    <optgroup key={layout} label={layout === 'legacy' ? 'Existing / shared positions' : 'Magazine positions'}>
                      {placementChoices.filter(p => p.layout === layout).map(p => (
                        <option key={p.key} value={p.key} disabled={!p.available}>{p.label}</option>
                      ))}
                    </optgroup>
                  ))}

                </select>
                {data.ad_name.startsWith('magazine_') && <p className="mt-2 text-sm text-muted-foreground">Magazine: enable Global Ad, remove category assignments and upload an image. Ad Code is not rendered.</p>}
                {errors.ad_name && <p role="alert" className="mt-2 text-sm text-red-600">{errors.ad_name}</p>}
              </div>


              {/* URL */}
              <div>
                <label className="text-sm font-medium">Ad URL</label>
                <Input
                value={data.ad_url}
                onChange={(e)=>setData("ad_url",e.target.value)}
                />
              </div>


              {/* Image Upload */}
              <div>
                <label className="text-sm font-medium">Ad Image</label>

                <Input
                type="file"
                onChange={handleImage}
                />

                {preview && (
                  <img
                  src={preview}
                  className="mt-3 w-64 rounded border"
                  />
                )}
              </div>


              {/* Ad Code */}
              <div>
                <label className="text-sm font-medium">Ad Code</label>
                <Textarea
                value={data.ad_code}
                onChange={(e)=>setData("ad_code",e.target.value)}
                rows={4}
                />
              </div>


              {/* Switches */}
              <div className="flex gap-10">

                <div className="flex items-center gap-3">
                  <Switch
                  checked={data.is_global}
                  onCheckedChange={(v)=>setData("is_global",v)}
                  />
                  <span>Global Ad</span>
                </div>

                <div className="flex items-center gap-3">
                  <Switch
                  checked={data.status}
                  onCheckedChange={(v)=>setData("status",v)}
                  />
                  <span>Status</span>
                </div>

              </div>


              {/* Categories */}
                <div>

                  <label className="font-medium">Categories</label>

                  <CheckboxGroup
                    items={categories}
                    selected={data.categories}
                    onChange={(val)=>setData("categories",val)}
                  />

                </div>


              {/* Sub Categories */}
                <div>

                  <label className="font-medium">Sub Categories</label>

                  <CheckboxGroup
                    items={subCategories}
                    selected={data.sub_categories}
                    onChange={(val)=>setData("sub_categories",val)}
                  />

                </div>


              <Button disabled={processing}>
                Create Advertisement
              </Button>

            </form>

          </CardContent>
        </Card>

      </div>
    </AppLayout>
  )
}