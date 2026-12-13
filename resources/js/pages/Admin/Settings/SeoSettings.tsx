import { Head, useForm } from "@inertiajs/react";
import { FormEvent, useEffect } from "react";
import { toast } from "react-hot-toast";

import { Button } from "@/components/ui/button";
import AppLayout from "@/layouts/app-layout";
declare function route(name: string, params?: any): string

const breadcrumbs = [
    {
        title: "SEO Settings",
        href: route("admin.settings.seo"),
    },
];

interface SeoSettingsProps {
    seo: {
        site_name?: string;
        meta_title?: string;
        meta_description?: string;
        meta_keywords?: string;

        og_title?: string;
        og_description?: string;
        og_image?: string;

        twitter_title?: string;
        twitter_description?: string;
        twitter_image?: string;

        index_site?: boolean;
        
        google_verification_code?: string;
        bing_verification_code?: string;

        robots_content?: string;
        google_analytics_id?: string;
        google_tag_manager_id?: string;
        facebook_app_id?: string;
        default_author?: string;
        publisher_name?: string;
        publisher_logo?: string;
        default_share_image?: string;

        copyright_credit?: string;

    } | null;
}

export default function SeoSettings({ seo }: SeoSettingsProps) {
    const { data, setData, post, processing, errors, recentlySuccessful } =
        useForm({
            site_name: seo?.site_name ?? "",
            meta_title: seo?.meta_title ?? "",
            meta_description: seo?.meta_description ?? "",
            meta_keywords: seo?.meta_keywords ?? "",

            og_title: seo?.og_title ?? "",
            og_description: seo?.og_description ?? "",
            og_image: null as File | null,

            twitter_title: seo?.twitter_title ?? "",
            twitter_description: seo?.twitter_description ?? "",
            twitter_image: null as File | null,

            index_site: seo?.index_site ?? true,

            google_verification_code: seo?.google_verification_code ?? "",
            bing_verification_code: seo?.bing_verification_code ?? "",
            copyright_credit: seo?.copyright_credit ?? "",
            publisher_name: seo?.publisher_name ?? "",
            default_author: seo?.default_author ?? "",
            google_analytics_id: seo?.google_analytics_id ?? "",
            google_tag_manager_id: seo?.google_tag_manager_id ?? "",
            facebook_app_id: seo?.facebook_app_id ?? "",
            robots_content: seo?.robots_content ?? "",

            publisher_logo: null as File | null,
            default_share_image: null as File | null,
        });

    useEffect(() => {
        if (recentlySuccessful) {
            toast.success("SEO settings updated successfully.");
        }
    }, [recentlySuccessful]);

    const submit = (e: FormEvent) => {
        e.preventDefault();

        post(route("admin.settings.seo.store"), {
            forceFormData: true,

            onError: () => {
                toast.error("Please fix the validation errors.");
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="SEO Settings" />
            <div className="max-w-7xl p-10">
                <form
                    onSubmit={submit}
                    className="space-y-6 p-6"
                >
                    <div>
                        <h1 className="text-3xl font-bold">
                            SEO Settings
                        </h1>

                        <p className="mt-2 text-sm text-gray-500">
                            Configure your website SEO, Open Graph and Twitter Card
                            information.
                        </p>
                    </div>

                    {/* General SEO */}

                    <div className="rounded-xl border bg-white p-6 shadow-sm">

                        <h2 className="mb-6 text-xl font-semibold">
                            General SEO
                        </h2>

                        <div className="grid gap-6 md:grid-cols-2">

                            <div>
                                <label className="mb-2 block font-medium">
                                    Site Name
                                </label>

                                <input
                                    type="text"
                                    value={data.site_name}
                                    onChange={(e) =>
                                        setData("site_name", e.target.value)
                                    }
                                    className="w-full rounded-lg border p-3"
                                />

                                {errors.site_name && (
                                    <p className="mt-1 text-sm text-red-600">
                                        {errors.site_name}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label className="mb-2 block font-medium">
                                    Meta Title
                                </label>

                                <input
                                    type="text"
                                    value={data.meta_title}
                                    onChange={(e) =>
                                        setData("meta_title", e.target.value)
                                    }
                                    className="w-full rounded-lg border p-3"
                                />

                                {errors.meta_title && (
                                    <p className="mt-1 text-sm text-red-600">
                                        {errors.meta_title}
                                    </p>
                                )}
                            </div>

                        </div>

                        <div className="mt-6">

                            <label className="mb-2 block font-medium">
                                Meta Description
                            </label>

                            <textarea
                                rows={4}
                                value={data.meta_description}
                                onChange={(e) =>
                                    setData(
                                        "meta_description",
                                        e.target.value
                                    )
                                }
                                className="w-full rounded-lg border p-3"
                            />

                        </div>

                        <div className="mt-6">

                            <label className="mb-2 block font-medium">
                                Meta Keywords
                            </label>

                            <textarea
                                rows={3}
                                value={data.meta_keywords}
                                onChange={(e) =>
                                    setData(
                                        "meta_keywords",
                                        e.target.value
                                    )
                                }
                                className="w-full rounded-lg border p-3"
                            />

                        </div>

                        <div className="mt-6">

                            <label className="flex items-center gap-3">

                                <input
                                    type="checkbox"
                                    checked={data.index_site}
                                    onChange={(e) =>
                                        setData(
                                            "index_site",
                                            e.target.checked
                                        )
                                    }
                                />

                                <span>
                                    Allow search engines to index this website
                                </span>

                            </label>

                        </div>

                    </div>

                    {/* Publisher */}

                    <div className="rounded-xl border bg-white p-6 shadow-sm">

                        <h2 className="mb-6 text-xl font-semibold">
                            Publisher Information
                        </h2>

                        <div className="grid gap-6 md:grid-cols-2">

                            <input
                                type="text"
                                placeholder="Publisher Name"
                                value={data.publisher_name}
                                onChange={(e)=>setData("publisher_name",e.target.value)}
                                className="rounded-lg border p-3"
                            />

                            <input
                                type="text"
                                placeholder="Default Author"
                                value={data.default_author}
                                onChange={(e)=>setData("default_author",e.target.value)}
                                className="rounded-lg border p-3"
                            />

                        </div>

                        <div className="mt-6">

                            <label className="mb-2 block font-medium">
                                Publisher Logo
                            </label>

                            {seo?.publisher_logo && (
                                <img
                                    src={`/storage/${seo.publisher_logo}`}
                                    className="mb-4 h-24 rounded border"
                                />
                            )}

                            <input
                                type="file"
                                accept="image/*"
                                onChange={(e)=>
                                    setData(
                                        "publisher_logo",
                                        e.target.files?.[0] ?? null
                                    )
                                }
                            />

                        </div>

                        <div className="mt-6">

                            <label className="mb-2 block font-medium">
                                Default Share Image
                            </label>

                            {seo?.default_share_image && (
                                <img
                                    src={`/storage/${seo.default_share_image}`}
                                    className="mb-4 h-32 rounded border"
                                />
                            )}

                            
                            <input
                                type="file"
                                accept="image/*"
                                onChange={(e) =>
                                    setData(
                                        "default_share_image",
                                        e.target.files?.[0] ?? null
                                    )
                                }
                            />

                        </div>

                    </div>

                    {/* Verification Codes */}

                    <div className="rounded-xl border bg-white p-6 shadow-sm">

                        <h2 className="mb-6 text-xl font-semibold">
                            Search Engine Verification Codes
                        </h2>

                        <div className="space-y-5">
                            <label className="mb-2 block font-medium">
                                Google Verification Code
                            </label>
                            <input
                                type="text"
                                placeholder="Google Verification Code"
                                value={data.google_verification_code}
                                onChange={(e) =>
                                    setData("google_verification_code", e.target.value)
                                }
                                className="w-full rounded-lg border p-3"
                            />

                            <label className="mb-2 block font-medium">
                                Bing Verification Code
                            </label>

                            <input
                                type="text"
                                placeholder="Bing Verification Code"
                                value={data.bing_verification_code}
                                onChange={(e) =>
                                    setData("bing_verification_code", e.target.value)
                                }
                                className="w-full rounded-lg border p-3"
                            />

                        </div>

                    </div>

                    {/* Google Services */}

                    <div className="rounded-xl border bg-white p-6 shadow-sm">

                        <h2 className="mb-6 text-xl font-semibold">
                            Google Services
                        </h2>

                        <div className="space-y-5">

                            <input
                                type="text"
                                placeholder="Google Analytics ID (G-XXXXXXXX)"
                                value={data.google_analytics_id}
                                onChange={(e)=>
                                    setData("google_analytics_id",e.target.value)
                                }
                                className="w-full rounded-lg border p-3"
                            />

                            <input
                                type="text"
                                placeholder="Google Tag Manager ID (GTM-XXXXXX)"
                                value={data.google_tag_manager_id}
                                onChange={(e)=>
                                    setData("google_tag_manager_id",e.target.value)
                                }
                                className="w-full rounded-lg border p-3"
                            />

                        </div>

                    </div>

                    {/* Facebook */}

                    <div className="rounded-xl border bg-white p-6 shadow-sm">

                        <h2 className="mb-6 text-xl font-semibold">
                            Facebook
                        </h2>

                        <input
                            type="text"
                            placeholder="Facebook App ID"
                            value={data.facebook_app_id}
                            onChange={(e)=>
                                setData("facebook_app_id",e.target.value)
                            }
                            className="w-full rounded-lg border p-3"
                        />

                    </div>

                    {/* Open Graph */}

                    <div className="rounded-xl border bg-white p-6 shadow-sm">

                        <h2 className="mb-6 text-xl font-semibold">
                            Open Graph (Facebook)
                        </h2>

                        <div className="space-y-5">

                            <input
                                type="text"
                                placeholder="OG Title"
                                value={data.og_title}
                                onChange={(e) =>
                                    setData("og_title", e.target.value)
                                }
                                className="w-full rounded-lg border p-3"
                            />

                            <textarea
                                rows={4}
                                placeholder="OG Description"
                                value={data.og_description}
                                onChange={(e) =>
                                    setData(
                                        "og_description",
                                        e.target.value
                                    )
                                }
                                className="w-full rounded-lg border p-3"
                            />

                            {seo?.og_image && (
                                <img
                                    src={`/storage/${seo.og_image}`}
                                    className="h-32 rounded-lg border"
                                />
                            )}

                            <input
                                type="file"
                                accept="image/*"
                                onChange={(e) =>
                                    setData(
                                        "og_image",
                                        e.target.files?.[0] ?? null
                                    )
                                }
                            />

                        </div>

                    </div>

                    {/* Twitter */}

                    <div className="rounded-xl border bg-white p-6 shadow-sm">

                        <h2 className="mb-6 text-xl font-semibold">
                            Twitter Card
                        </h2>

                        <div className="space-y-5">

                            <input
                                type="text"
                                placeholder="Twitter Title"
                                value={data.twitter_title}
                                onChange={(e) =>
                                    setData(
                                        "twitter_title",
                                        e.target.value
                                    )
                                }
                                className="w-full rounded-lg border p-3"
                            />

                            <textarea
                                rows={4}
                                placeholder="Twitter Description"
                                value={data.twitter_description}
                                onChange={(e) =>
                                    setData(
                                        "twitter_description",
                                        e.target.value
                                    )
                                }
                                className="w-full rounded-lg border p-3"
                            />

                            {seo?.twitter_image && (
                                <img
                                    src={`/storage/${seo.twitter_image}`}
                                    className="h-32 rounded-lg border"
                                />
                            )}

                            <input
                                type="file"
                                accept="image/*"
                                onChange={(e) =>
                                    setData(
                                        "twitter_image",
                                        e.target.files?.[0] ?? null
                                    )
                                }
                            />

                        </div>

                    </div>

                    {/* Robots */}

                    <div className="rounded-xl border bg-white p-6 shadow-sm">

                        <h2 className="mb-6 text-xl font-semibold">
                            Robots.txt
                        </h2>

                        <textarea
                            rows={12}
                            placeholder="Leave empty to use the automatically generated robots.txt"
                            value={data.robots_content}
                            onChange={(e)=>
                                setData("robots_content",e.target.value)
                            }
                            className="w-full rounded-lg border p-3 font-mono text-sm"
                        />

                    </div>

                    <div className="rounded-xl border bg-white p-6 shadow-sm">

                        <h2 className="mb-6 text-xl font-semibold">
                            Copyright Credit
                        </h2>

                        <input
                            type="text"
                            placeholder="Copyright Credit"
                            value={data.copyright_credit}
                            onChange={(e) =>
                                setData(
                                    "copyright_credit",
                                    e.target.value
                                )
                            }
                            className="w-full rounded-lg border p-3"
                        />

                    </div>

                    <div className="flex justify-end">

                        <Button
                            type="submit"
                            disabled={processing}
                        >
                            {processing
                                ? "Saving..."
                                : "Save SEO Settings"}
                        </Button>

                    </div>

                </form>
            </div>
        </AppLayout>
    );
}