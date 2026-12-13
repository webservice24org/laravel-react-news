declare function route(
  name: string,
  params?: any
): string
import { useForm } from "@inertiajs/react"
import { useState } from "react"
import toast from "react-hot-toast"

import { Button } from "@/components/ui/button"
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from "@/components/ui/dialog"
import { Input } from "@/components/ui/input"
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select"

import { Checkbox } from "../ui/checkbox"

interface EditUserProps {
  user: any
  roles: any[]
}

export function EditUser({ user, roles }: EditUserProps) {
  const [open, setOpen] = useState(false)

  const { data, setData, post, processing, errors } = useForm({
    name: user.name,
    email: user.email,
    role: user.roles[0]?.name || "", // assuming single role
    is_active: user.is_active,
    profile_photo: null as File | null,
  })

  const submit = (e: React.MouseEvent) => {
    e.preventDefault()

    post(route("admin.users.update", user.id), {
      forceFormData: true,
      onSuccess: () => {
        toast.success("User updated successfully!")
        setOpen(false)
      },
      onError: () => {
        toast.error("Failed to update user.")
      },
    })
  }

  return (
    <Dialog open={open} onOpenChange={setOpen}>
      <DialogTrigger asChild>
        <Button size="sm" variant="outline" onClick={() => setOpen(true)}>
          Edit
        </Button>
      </DialogTrigger>

      <DialogContent>
        <DialogHeader>
          <DialogTitle>Edit User</DialogTitle>
        </DialogHeader>

        <Input
          placeholder="Name"
          value={data.name}
          onChange={(e) => setData("name", e.target.value)}
        />
        {errors.name && <div className="text-red-500 text-sm">{errors.name}</div>}

        <Input
          placeholder="Email"
          value={data.email}
          onChange={(e) => setData("email", e.target.value)}
        />
        {errors.email && <div className="text-red-500 text-sm">{errors.email}</div>}

        {/* Role */}
        <div className="mt-2 space-y-1">
          
          <Select
            value={data.role}
            onValueChange={(value) => setData("role", value)}
          >
            <SelectTrigger className="w-full">
              <SelectValue placeholder="Select Role" />
            </SelectTrigger>

            <SelectContent>
              {roles.map((role) => (
                <SelectItem key={role.id} value={role.name}>
                  {role.name}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>

        <div className="space-y-2">
  <label className="text-sm font-medium">
    Profile Photo
  </label>

  <Input
    type="file"
    accept="image/*"
    onChange={(e) =>
      setData(
        "profile_photo",
        e.target.files?.[0] || null
      )
    }
  />

  {errors.profile_photo && (
    <div className="text-red-500 text-sm">
      {errors.profile_photo}
    </div>
  )}

  {/* Preview */}
  {(data.profile_photo || user.profile?.profile_photo) && (
    <div className="flex pt-2">
      <img
        src={
          data.profile_photo
            ? URL.createObjectURL(data.profile_photo)
            : `/storage/${user.profile.profile_photo}`
        }
        alt={user.name}
        className="h-24 w-24 rounded-full border-2 border-gray-200 object-cover"
      />
    </div>
  )}
</div>
        
        <div className="flex items-center gap-2">
          <Checkbox
            checked={data.is_active}
            onCheckedChange={(checked) => setData("is_active", !!checked)}
          />
          <span>Active</span>
        </div>

        {errors.role && <div className="text-red-500 text-sm">{errors.role}</div>}

        <Button
          onClick={submit}
          disabled={processing}
          className="mt-4"
        >
          {processing ? "Updating..." : "Update"}
        </Button>
      </DialogContent>
    </Dialog>
  )
}
