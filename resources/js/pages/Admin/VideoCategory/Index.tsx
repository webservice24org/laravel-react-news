declare function route(name: string, params?: any): string

import { Head, router } from "@inertiajs/react";
import {
    Plus,
    Pencil,
    Search,
} from "lucide-react";
import { useMemo, useState } from "react";
import { toast } from "react-hot-toast";

import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Switch } from "@/components/ui/switch";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table"
import AppLayout from "@/layouts/app-layout";

import DeleteButton from "./DeleteButton";
import FormModal from "./FormModal";


interface VideoCategory {

    id: number;

    name: string;

    slug: string;

    icon: string | null;

    description: string | null;

    sort_order: number;

    status: boolean;

    videos_count: number;

}

interface Props {

    categories: VideoCategory[];

}

export default function Index({

    categories,

}: Props) {

    const [search, setSearch] = useState("");

    const [showModal, setShowModal] = useState(false);

    const [editingCategory, setEditingCategory] =
        useState<VideoCategory | null>(null);

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    */

    const filteredCategories = useMemo(() => {

        const keyword = search.toLowerCase();

        return categories.filter((category) =>

            category.name
                .toLowerCase()
                .includes(keyword)

            ||

            category.slug
                .toLowerCase()
                .includes(keyword)

        );

    }, [categories, search]);

    /*
    |--------------------------------------------------------------------------
    | Toggle Status
    |--------------------------------------------------------------------------
    */

    function toggleStatus(

        category: VideoCategory,

        value: boolean

    ) {

        router.put(

            route(
                "admin.video-categories.status",
                category.id
            ),

            {

                status: value,

            },

            {

                preserveScroll: true,

                onSuccess: () =>

                    toast.success(
                        "Status updated."
                    ),

                onError: () =>

                    toast.error(
                        "Failed."
                    ),

            }

        );

    }

    return (

        <AppLayout>

            <Head title="Video Categories" />

            <div className="p-6 space-y-4">

                {/* Header */}

                <div className="flex items-center justify-between">

                    <h1 className="text-3xl font-bold">

                        Video Categories

                    </h1>

                    <Button
                        onClick={() => {

                            setEditingCategory(null);

                            setShowModal(true);

                        }}
                    >

                        <Plus className="mr-2 h-4 w-4" />

                        Add Category

                    </Button>

                </div>

                {/* Search */}

                <Card>

                    <CardContent className="pt-6">

                        <div className="relative">

                            <Search
                                className="absolute left-3 top-3 h-4 w-4 text-muted-foreground"
                            />

                            <Input

                                placeholder="Search category..."

                                value={search}

                                onChange={(e) =>
                                    setSearch(
                                        e.target.value
                                    )
                                }

                                className="pl-10"

                            />

                        </div>

                    </CardContent>

                </Card>

                {/* Table */}

                <Card>

                    <CardHeader>

                        <CardTitle>

                            Categories

                        </CardTitle>

                    </CardHeader>

                    <CardContent>

                        <div className="overflow-x-auto">

                            <Table className="w-full text-sm border p-2">

                                <TableHeader>

                                    <TableRow>

                                        <TableHead className="text-left border-r">Name</TableHead>

                                        <TableHead className="border-r">Slug</TableHead>

                                        <TableHead className="border-r">Videos</TableHead>

                                        <TableHead className="border-r">Order </TableHead>

                                        <TableHead className="border-r">Status </TableHead>

                                        <TableHead className="text-right">Action</TableHead>

                                    </TableRow>

                                </TableHeader>

                                <TableBody>

                                    {filteredCategories.map(

                                        (category) => (

                                            <TableRow

                                                key={
                                                    category.id
                                                }

                                                className="border-b"

                                            >

                                                <TableCell className="py-4 border-r font-medium">

                                                    {

                                                        category.name

                                                    }

                                                </TableCell>

                                                <TableCell className="border-r">

                                                    <Badge
                                                        variant="secondary"
                                                    >

                                                        {

                                                            category.slug

                                                        }

                                                    </Badge>

                                                </TableCell>

                                                <TableCell className="border-r">

                                                    {

                                                        category.videos_count

                                                    }

                                                </TableCell>

                                                <TableCell className="border-r">

                                                    {

                                                        category.sort_order

                                                    }

                                                </TableCell>

                                                <TableCell className="border-r">

                                                    <Switch

                                                        checked={
                                                            category.status
                                                        }

                                                        onCheckedChange={(
                                                            value
                                                        ) =>
                                                            toggleStatus(
                                                                category,
                                                                value
                                                            )
                                                        }

                                                    />

                                                </TableCell>

                                                <TableCell>

                                                    <div className="flex justify-end gap-2">

                                                        <Button

                                                            variant="outline"

                                                            size="icon"

                                                            onClick={() => {

                                                                setEditingCategory(
                                                                    category
                                                                );

                                                                setShowModal(
                                                                    true
                                                                );

                                                            }}

                                                        >

                                                            <Pencil className="h-4 w-4" />

                                                        </Button>

                                                        <DeleteButton
                                                            categoryId={category.id}
                                                            categoryName={category.name}
                                                        />

                                                    </div>

                                                </TableCell>

                                            </TableRow>

                                        )

                                    )}

                                </TableBody>

                            </Table>

                        </div>

                    </CardContent>

                </Card>

            </div>

            <FormModal

                open={showModal}

                onClose={() =>
                    setShowModal(false)
                }

                category={editingCategory}

            />

        </AppLayout>

    );

}