"use client"
declare function route(
    name: string,
    params?: any
): string;
import { Head, Link, router, usePage } from "@inertiajs/react"
import { MoreHorizontal, Pencil, Power, FilterX, ImageIcon, Download } from "lucide-react"
import React, { useMemo, useState } from "react"
import { toast } from "react-hot-toast"

import BulkDeleteNewsButton from "@/components/Admin/News/BulkDeleteNewsButton"
import DeleteNewsButton from "@/components/Admin/News/DeleteNewsButton"
import SocialCardPresetDialog from "@/components/Admin/News/SocialCardPresetDialog";
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu"
import { Input } from "@/components/ui/input"
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table"
import AppLayout from "@/layouts/app-layout"

declare function route(name: string, params?: any): string

type Id = number
type Category = { id: Id; name: string }
type Tag = { id: Id; name: string }
type Author = { id: Id; name: string }

type NewsPostRow = {
  id: Id
  news_title: string
  is_lead: boolean
  is_sub_lead: boolean
  view_count: number
  status: "draft" | "published" | "scheduled"
  categories?: Category[]
  tags?: Tag[]
  author?: Author | null
  created_at?: string
  is_active?: boolean
}

type PaginatorLink = {
  url: string | null
  label: string
  active: boolean
}

type Paginator<T> = {
  data: T[]
  current_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
  links: PaginatorLink[]
}

import { type BreadcrumbItem } from "@/types"

const breadcrumbs: BreadcrumbItem[] = [
  { title: "News Posts", href: "/admin/news-posts" },
]

interface IndexProps {
  newsPosts: Paginator<NewsPostRow>
  categories?: Category[]
  authors?: Author[]
}

interface PermissionPageProps extends Record<string, unknown> {
  auth?: { permissions?: string[] }
}

export default function Index({ newsPosts, categories = [], authors = [] }: IndexProps) {
  const { props } = usePage<PermissionPageProps>()
  const permissions = props.auth?.permissions ?? []
  const can = (permission: string) => permissions.includes(permission)
  const [q, setQ] = useState("")
  const [selected, setSelected] = useState<number[]>([])

  // Filter States
  const [selectedCategory, setSelectedCategory] = useState<string>("all")
  const [selectedAuthor, setSelectedAuthor] = useState<string>("all")
  const [selectedStatus, setSelectedStatus] = useState<string>("all")
  const [selectedActive, setSelectedActive] = useState<string>("all")

  // Extract unique authors dynamically if not passed from backend props
  const availableAuthors = useMemo(() => {
    if (authors.length > 0) return authors
    const map = new Map<number, Author>()
    newsPosts.data.forEach((n) => {
      if (n.author) map.set(n.author.id, n.author)
    })
    return Array.from(map.values())
  }, [authors, newsPosts.data])

  // Extract unique categories dynamically if not passed from backend props
  const availableCategories = useMemo(() => {
    if (categories.length > 0) return categories
    const map = new Map<number, Category>()
    newsPosts.data.forEach((n) => {
      n.categories?.forEach((c) => map.set(c.id, c))
    })
    return Array.from(map.values())
  }, [categories, newsPosts.data])

  // Filter logic combining Search Input + Dropdown Filters
  const rows = useMemo(() => {
    return newsPosts.data.filter((n) => {
      // 1. Search Query Filter
      const searchVal = q.trim().toLowerCase()
      if (searchVal) {
        const title = (n.news_title || "").toLowerCase()
        const status = (n.status || "").toLowerCase()
        const author = (n.author?.name || "").toLowerCase()
        const cats = (n.categories || []).map((c) => c.name.toLowerCase()).join(" ")
        const tags = (n.tags || []).map((t) => t.name.toLowerCase()).join(" ")

        const matchesSearch =
          title.includes(searchVal) ||
          status.includes(searchVal) ||
          author.includes(searchVal) ||
          cats.includes(searchVal) ||
          tags.includes(searchVal)

        if (!matchesSearch) return false
      }

      // 2. Category Filter
      if (selectedCategory !== "all") {
        const hasCategory = n.categories?.some((c) => c.id === Number(selectedCategory))
        if (!hasCategory) return false
      }

      // 3. Author Filter
      if (selectedAuthor !== "all") {
        if (n.author?.id !== Number(selectedAuthor)) return false
      }

      // 4. Status Filter (Published / Draft / Scheduled)
      if (selectedStatus !== "all") {
        if (n.status !== selectedStatus) return false
      }

      // 5. Active / Inactive Filter
      if (selectedActive !== "all") {
        const isActive = n.is_active ?? true
        if (selectedActive === "active" && !isActive) return false
        if (selectedActive === "inactive" && isActive) return false
      }

      return true
    })
  }, [q, newsPosts.data, selectedCategory, selectedAuthor, selectedStatus, selectedActive])

  const slBase = (newsPosts.from ?? 1) - 1

  const go = (url: string | null) => {
    if (!url) return
    router.visit(url, { preserveScroll: true, preserveState: true })
  }

  const resetFilters = () => {
    setQ("")
    setSelectedCategory("all")
    setSelectedAuthor("all")
    setSelectedStatus("all")
    setSelectedActive("all")
  }

  const hasActiveFilters =
    q !== "" ||
    selectedCategory !== "all" ||
    selectedAuthor !== "all" ||
    selectedStatus !== "all" ||
    selectedActive !== "all"

  const statusBadge = (status: NewsPostRow["status"]) => {
    if (status === "published") return <Badge className="bg-green-600">Published</Badge>
    if (status === "scheduled") return <Badge className="bg-amber-600">Scheduled</Badge>
    return <Badge variant="secondary">Draft</Badge>
  }

  const handleToggleActive = (id: number, currentTitle: string) => {
    const toastId = toast.loading("Updating status...")

    router.patch(
      route("admin.news-posts.toggle-active", id),
      {},
      {
        preserveScroll: true,
        onSuccess: () => {
          toast.success(`Updated status for "${currentTitle}"`, { id: toastId })
        },
        onError: (errors) => {
          console.error("Toggle active error:", errors)
          toast.error("Failed to update post status.", { id: toastId })
        },
      }
    )
  }

  const toggleOne = (id: number) => {
    setSelected((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]))
  }

  const toggleAllOnPage = () => {
    const ids = rows.map((r) => r.id)
    const allSelected = ids.length > 0 && ids.every((id) => selected.includes(id))

    setSelected((prev) => {
      if (allSelected) return prev.filter((id) => !ids.includes(id))
      const next = new Set(prev)
      ids.forEach((id) => next.add(id))
      return Array.from(next)
    })
  }

  const allChecked = rows.length > 0 && rows.every((r) => selected.includes(r.id))

  const selectClass = "h-9 rounded-md border border-neutral-200 bg-white px-3 py-1 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-neutral-950 dark:border-neutral-800 dark:bg-neutral-950 dark:text-neutral-50"

  const [socialCardNews, setSocialCardNews] =
    useState<(typeof rows)[number] | null>(null);

  const [socialCardPresetOpen, setSocialCardPresetOpen] =
      useState(false);

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="News Posts" />

      <div className="p-4 md:p-6 space-y-4">
        {/* Top Action Header */}
        <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
          <div>
            <h1 className="text-xl font-semibold text-neutral-900 dark:text-white">News Posts</h1>
            <div className="text-sm text-neutral-500">
              Showing {rows.length} of {newsPosts.total} results
            </div>
          </div>

          <div className="flex items-center gap-2">
            {can("news.posts.delete") && (
              <BulkDeleteNewsButton
                ids={selected}
                onDeleted={() => setSelected([])}
              />
            )}

            {can("news.posts.create") && (
              <Link href={route("admin.news-posts.create")}>
                <Button type="button">Add New</Button>
              </Link>
            )}
          </div>
        </div>

        {/* Filter Toolbar */}
        <div className="flex flex-wrap items-center gap-2 rounded-lg border bg-neutral-50/50 p-3 dark:bg-neutral-900/50">
          <Input
            value={q}
            onChange={(e) => setQ(e.target.value)}
            placeholder="Search posts..."
            className="w-full md:w-55"
          />

          {/* Category Filter */}
          <select
            value={selectedCategory}
            onChange={(e) => setSelectedCategory(e.target.value)}
            className={selectClass}
          >
            <option value="all">All Categories</option>
            {availableCategories.map((c) => (
              <option key={c.id} value={c.id}>
                {c.name}
              </option>
            ))}
          </select>

          {/* Author Filter */}
          <select
            value={selectedAuthor}
            onChange={(e) => setSelectedAuthor(e.target.value)}
            className={selectClass}
          >
            <option value="all">All Authors</option>
            {availableAuthors.map((a) => (
              <option key={a.id} value={a.id}>
                {a.name}
              </option>
            ))}
          </select>

          {/* Post Status Filter */}
          <select
            value={selectedStatus}
            onChange={(e) => setSelectedStatus(e.target.value)}
            className={selectClass}
          >
            <option value="all">All Statuses</option>
            <option value="published">Published</option>
            <option value="draft">Draft</option>
            <option value="scheduled">Scheduled</option>
          </select>

          {/* Active / Inactive Filter */}
          <select
            value={selectedActive}
            onChange={(e) => setSelectedActive(e.target.value)}
            className={selectClass}
          >
            <option value="all">Active & Inactive</option>
            <option value="active">Active Only</option>
            <option value="inactive">Inactive Only</option>
          </select>

          {/* Clear Filters Button */}
          {hasActiveFilters && (
            <Button
              type="button"
              variant="ghost"
              size="sm"
              onClick={resetFilters}
              className="text-neutral-500 hover:text-neutral-900 dark:hover:text-white"
            >
              <FilterX className="mr-1.5 h-4 w-4" />
              Reset
            </Button>
          )}
        </div>

        {/* Table */}
        <div className="rounded-md border bg-white dark:bg-gray-900 overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead className="w-12 border-r text-center">
                  {can("news.posts.delete") && <input type="checkbox" checked={allChecked} onChange={toggleAllOnPage} />}
                </TableHead>

                <TableHead className="w-15 border-r">SL</TableHead>
                <TableHead className="border-r">News Title</TableHead>
                <TableHead className="w-22.5 text-center border-r">Lead</TableHead>
                <TableHead className="w-27.5 text-center border-r">Sub Lead</TableHead>
                <TableHead className="w-30 text-center border-r">Views</TableHead>
                <TableHead className="w-32.5 border-r text-center">Status</TableHead>
                <TableHead className="w-28 border-r text-center">Active</TableHead>
                <TableHead className="w-22.5 text-right">Actions</TableHead>
              </TableRow>
            </TableHeader>

            <TableBody>
              {rows.length === 0 ? (
                <TableRow>
                  <TableCell colSpan={9} className="py-10 text-center text-sm text-neutral-500">
                    No news posts matching the selected filters.
                  </TableCell>
                </TableRow>
              ) : (
                rows.map((n, idx) => {
                  const isActive = n.is_active ?? true

                  return (
                    <TableRow key={n.id}>
                      <TableCell className="border-r text-center">
                        {can("news.posts.delete") && (
                          <input
                            type="checkbox"
                            checked={selected.includes(n.id)}
                            onChange={() => toggleOne(n.id)}
                          />
                        )}
                      </TableCell>

                      <TableCell className="text-neutral-600 border-r">{n.id}</TableCell>

                      <TableCell className="border-r">
                        <div className="space-y-1">
                          <div className="font-medium text-neutral-900 dark:text-white">{n.news_title}</div>

                          <div className="flex flex-wrap items-center gap-2 text-xs text-neutral-500">
                            {n.author?.name ? <span>By: {n.author.name}</span> : null}

                            {(n.categories?.length ?? 0) > 0 ? (
                              <span>
                                • Categories: {n.categories!.slice(0, 2).map((c) => c.name).join(", ")}
                                {(n.categories!.length ?? 0) > 2 ? "…" : ""}
                              </span>
                            ) : null}

                            {(n.tags?.length ?? 0) > 0 ? (
                              <span>
                                • Tags: {n.tags!.slice(0, 2).map((t) => t.name).join(", ")}
                                {(n.tags!.length ?? 0) > 2 ? "…" : ""}
                              </span>
                            ) : null}
                          </div>
                        </div>
                      </TableCell>

                      <TableCell className="text-center border-r">
                        {n.is_lead ? <Badge className="bg-blue-600">Yes</Badge> : <Badge variant="secondary">No</Badge>}
                      </TableCell>

                      <TableCell className="text-center border-r">
                        {n.is_sub_lead ? <Badge className="bg-indigo-600">Yes</Badge> : <Badge variant="secondary">No</Badge>}
                      </TableCell>

                      <TableCell className="text-center border-r">{n.view_count ?? 0}</TableCell>

                      <TableCell className="border-r text-center">{statusBadge(n.status)}</TableCell>

                      <TableCell className="border-r text-center">
{can("news.posts.publish") ? (                        <button
                          type="button"
                          onClick={() => handleToggleActive(n.id, n.news_title)}
                          className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium cursor-pointer transition-colors ${
                            isActive
                              ? "bg-emerald-100 text-emerald-800 hover:bg-emerald-200 dark:bg-emerald-950 dark:text-emerald-300"
                              : "bg-rose-100 text-rose-800 hover:bg-rose-200 dark:bg-rose-950 dark:text-rose-300"
                          }`}
                        >
                          <span className={`h-1.5 w-1.5 rounded-full ${isActive ? "bg-emerald-500" : "bg-rose-500"}`} />
                          {isActive ? "Active" : "Inactive"}
                        </button>) : (isActive ? "Active" : "Inactive")}
                      </TableCell>

                      <TableCell className="text-right">
                      <DropdownMenu>
                          <DropdownMenuTrigger asChild>
                              <Button variant="ghost" size="icon">
                                  <MoreHorizontal className="h-4 w-4" />
                              </Button>
                          </DropdownMenuTrigger>

                          <DropdownMenuContent
                              align="end"
                              className="w-56"
                          >
                              {can("news.posts.edit") && (                              <DropdownMenuItem asChild>
                                  <Link
                                      href={route(
                                          "admin.news-posts.edit",
                                          n.id
                                      )}
                                      className="flex items-center gap-2"
                                  >
                                      <Pencil className="h-4 w-4" />
                                      Edit
                                  </Link>
                              </DropdownMenuItem>)}

                              {can("news.posts.publish") && (                              <DropdownMenuItem
                                  onClick={() =>
                                      handleToggleActive(
                                          n.id,
                                          n.news_title
                                      )
                                  }
                                  className="flex cursor-pointer items-center gap-2"
                              >
                                  <Power className="h-4 w-4" />
                                  Mark as{" "}
                                  {isActive
                                      ? "Inactive"
                                      : "Active"}
                              </DropdownMenuItem>)}

                              {/* Create Social Card */}
                              {can("seo.manage") && (                              <DropdownMenuItem
                                    onClick={() => {
                                        setSocialCardNews(n);
                                        setSocialCardPresetOpen(true);
                                    }}
                                    className="flex cursor-pointer items-center gap-2"
                                >
                                    <ImageIcon className="h-4 w-4" />
                                    Create Social Card
                                </DropdownMenuItem>)}

                              {can("seo.manage") && (
                                <DropdownMenuItem
                                    onClick={() =>
                                        router.visit(
                                            route(
                                                "admin.news-posts.social-card.download",
                                                n.id
                                            )
                                        )
                                    }
                                    className="flex cursor-pointer items-center gap-2"
                                >
                                    <Download className="h-4 w-4" />
                                    Download Social Card
                                </DropdownMenuItem>
                              )}

                              <DropdownMenuSeparator />

                              {can("news.posts.delete") && (                              <DropdownMenuItem
                                  onSelect={(e) =>
                                      e.preventDefault()
                                  }
                                  className="flex items-center gap-2 text-red-600 focus:text-red-600"
                              >
                                  <DeleteNewsButton
                                      id={n.id}
                                      title={n.news_title}
                                  />
                              </DropdownMenuItem>)}
                          </DropdownMenuContent>
                      </DropdownMenu>
                  </TableCell>
                    </TableRow>
                  )
                })
              )}
            </TableBody>
          </Table>
        </div>

        {/* Pagination */}
        <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
          <div className="text-sm text-neutral-500">
            Page {newsPosts.current_page} • {newsPosts.per_page} per page • Total {newsPosts.total}
          </div>

          <div className="flex flex-wrap items-center gap-2">
            {newsPosts.links.map((l, i) => (
              <Button
                key={i}
                type="button"
                variant={l.active ? "default" : "outline"}
                size="sm"
                disabled={!l.url}
                onClick={() => go(l.url)}
              >
                <span dangerouslySetInnerHTML={{ __html: l.label }} />
              </Button>
            ))}
          </div>
        </div>

        <SocialCardPresetDialog
            open={socialCardPresetOpen}
            news={socialCardNews}
            onOpenChange={setSocialCardPresetOpen}
        />
      
      </div>
    </AppLayout>
  )
}