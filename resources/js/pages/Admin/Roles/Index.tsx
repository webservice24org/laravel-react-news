declare function route(name: string, params?: any): string;
import { Head, router } from "@inertiajs/react"
import { useEffect, useMemo, useState } from "react"
import { toast } from "react-hot-toast"

import { Button } from "@/components/ui/button"
import { Checkbox } from "@/components/ui/checkbox"
import AppLayout from "@/layouts/app-layout"

type Permission = { name: string; label: string }
type PermissionGroup = { title: string; permissions: Permission[] }
type Role = { id: number; name: string; permissions: string[]; protected: boolean }

export default function Index({
  roles,
  permissionGroups,
}: {
  roles: Role[]
  permissionGroups: PermissionGroup[]
}) {
  const [selectedRoleId, setSelectedRoleId] = useState(roles[0]?.id)
  const role = roles.find((item) => item.id === selectedRoleId) ?? roles[0]
  const [selectedPermissions, setSelectedPermissions] = useState<string[]>(role?.permissions ?? [])
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    setSelectedPermissions(role?.permissions ?? [])
  }, [role?.id, role?.permissions])

  const totalPermissions = useMemo(
    () => permissionGroups.reduce((count, group) => count + group.permissions.length, 0),
    [permissionGroups],
  )

  const togglePermission = (name: string, checked: boolean) => {
    setSelectedPermissions((current) =>
      checked ? [...new Set([...current, name])] : current.filter((item) => item !== name),
    )
  }

  const save = () => {
    if (!role || role.protected) return
    setSaving(true)
    router.put(
      `/admin/roles/${role.id}/permissions`,
      { permissions: selectedPermissions },
      {
        preserveScroll: true,
        onSuccess: () => toast.success(`Saved permissions for ${role.name}`),
        onError: () => toast.error("Could not save role permissions."),
        onFinish: () => setSaving(false),
      },
    )
  }

  return (
    <AppLayout breadcrumbs={[{ title: "Roles & Permissions", href: "/admin/roles" }]}>
      <Head title="Roles & Permissions" />
      <main className="mx-auto w-full max-w-7xl space-y-6 p-4 md:p-6">
        <header className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
          <div>
            <h1 className="text-2xl font-bold">Roles & Permissions</h1>
            <p className="mt-1 text-sm text-muted-foreground">
              Choose what each existing role can view and change. Access is checked on the server as well as in the menu.
            </p>
          </div>
          <Button onClick={save} disabled={!role || role.protected || saving}>
            {saving ? "Saving…" : "Save role permissions"}
          </Button>
        </header>

        <div className="grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">
          <aside className="space-y-2">
            <h2 className="px-1 text-sm font-semibold text-muted-foreground">Existing roles</h2>
            {roles.map((item) => (
              <button
                key={item.id}
                type="button"
                onClick={() => setSelectedRoleId(item.id)}
                className={`flex w-full items-center justify-between rounded-lg border px-4 py-3 text-left transition hover:bg-muted ${item.id === role?.id ? "border-primary bg-muted" : ""}`}
              >
                <span className="font-medium">{item.name}</span>
                <span className="text-xs text-muted-foreground">{item.permissions.length} permissions</span>
              </button>
            ))}
          </aside>

          <section className="space-y-5 rounded-xl border bg-card p-4 md:p-6">
            {role ? (
              <>
                <div className="flex flex-wrap items-start justify-between gap-3 border-b pb-4">
                  <div>
                    <h2 className="text-xl font-semibold">{role.name}</h2>
                    <p className="text-sm text-muted-foreground">
                      {role.protected
                        ? "The Admin role keeps full access to prevent administrator lockout."
                        : "Select capabilities for users assigned to this role."}
                    </p>
                  </div>
                  <span className="rounded-full bg-muted px-3 py-1 text-sm">
                    {selectedPermissions.length} selected
                  </span>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                  {permissionGroups.map((group) => (
                    <fieldset key={group.title} className="rounded-lg border p-4">
                      <legend className="px-1 font-semibold">{group.title}</legend>
                      <div className="mt-2 space-y-3">
                        {group.permissions.map((permission) => (
                          <label key={permission.name} className="flex cursor-pointer items-start gap-3 text-sm">
                            <Checkbox
                              checked={selectedPermissions.includes(permission.name)}
                              disabled={role.protected}
                              onCheckedChange={(checked) => togglePermission(permission.name, checked === true)}
                            />
                            <span>
                              <span className="block font-medium">{permission.label}</span>
                              <span className="block text-xs text-muted-foreground">{permission.name}</span>
                            </span>
                          </label>
                        ))}
                      </div>
                    </fieldset>
                  ))}
                </div>

                {role.name === "Editor" && (
                  <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100">
                    The default Editor profile can view, create, and edit news posts. Delete and publish access are separate permissions and are off by default.
                  </p>
                )}
                <p className="text-xs text-muted-foreground">
                  Permission catalog: {totalPermissions} capabilities. Users keep the access granted by every role assigned to them.
                </p>
              </>
            ) : (
              <p className="text-sm text-muted-foreground">No roles are available.</p>
            )}
          </section>
        </div>
      </main>
    </AppLayout>
  )
}
