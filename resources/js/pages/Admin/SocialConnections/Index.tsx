declare function route(name: string, params?: any): string

import { useForm } from "@inertiajs/react"
import { useEffect, FormEvent } from "react"
import toast from "react-hot-toast"

import { Button } from "@/components/ui/button"
import {
    Card,
    CardHeader,
    CardTitle,
    CardContent,
} from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import AppLayout from "@/layouts/app-layout"
import { BreadcrumbItem } from "@/types"

interface Social {
    facebook_url?: string
    twitter_url?: string
    pinterest_url?: string
    tiktok_url?: string
    instagram_url?: string
    youtube_url?: string
    whatsapp_url?: string

    facebook_page_url?: string
    facebook_page_id?: string

    youtube_channel_id?: string
    youtube_subscribe_layout?: "default" | "full"
    youtube_subscribe_theme?: "default" | "dark"
    youtube_subscribe_count?: "default" | "hidden"
}

interface PageProps {
    social: Social | null
}


export default function Index({ social }: PageProps) {
    const { data, setData, post, processing } = useForm({

      
        /*
        |--------------------------------------------------------------------------
        | Social Links
        |--------------------------------------------------------------------------
        */

        facebook_url: social?.facebook_url || "",
        twitter_url: social?.twitter_url || "",
        pinterest_url: social?.pinterest_url || "",
        tiktok_url: social?.tiktok_url || "",
        instagram_url: social?.instagram_url || "",
        youtube_url: social?.youtube_url || "",
        whatsapp_url: social?.whatsapp_url || "",

        /*
        |--------------------------------------------------------------------------
        | Facebook Widget
        |--------------------------------------------------------------------------
        */

        facebook_page_url: social?.facebook_page_url || "",
        facebook_page_id: social?.facebook_page_id || "",

        /*
        |--------------------------------------------------------------------------
        | YouTube Widget
        |--------------------------------------------------------------------------
        */

        youtube_channel_id: social?.youtube_channel_id || "",
        youtube_subscribe_layout:
            social?.youtube_subscribe_layout || "default",
        youtube_subscribe_theme:
            social?.youtube_subscribe_theme || "default",
        youtube_subscribe_count:
            social?.youtube_subscribe_count || "default",
    });

    useEffect(() => {
        if ((window as any).FB?.XFBML) {
            (window as any).FB.XFBML.parse();
        }
    }, [data.facebook_page_url]);

    useEffect(() => {
        if ((window as any).gapi?.ytsubscribe) {
            (window as any).gapi.ytsubscribe.go();
        }
    }, [
        data.youtube_channel_id,
        data.youtube_subscribe_layout,
        data.youtube_subscribe_theme,
        data.youtube_subscribe_count,
    ]);

    const submit = (e: FormEvent) => {
        e.preventDefault()

        post(route("admin.social-connections.store"), {
            onSuccess: () => {
                toast.success("Social connections saved successfully")
            },
        })
    }

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: "Social Connections",
            href: "/admin/social-connections",
        },
    ]

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <div className="max-w-7xl p-10">

                <form onSubmit={submit} className="space-y-8">

                    {/* =======================================================
                        SOCIAL LINKS
                    ======================================================== */}

                    <Card>

                        <CardHeader>

                            <CardTitle>

                                Social Media Links

                            </CardTitle>

                        </CardHeader>

                        <CardContent className="space-y-5">

                            <div>
                                <label className="text-sm font-medium">
                                    Facebook URL
                                </label>

                                <Input
                                    value={data.facebook_url}
                                    onChange={(e) =>
                                        setData(
                                            "facebook_url",
                                            e.target.value
                                        )
                                    }
                                />
                            </div>

                            <div>
                                <label className="text-sm font-medium">
                                    Twitter URL
                                </label>

                                <Input
                                    value={data.twitter_url}
                                    onChange={(e) =>
                                        setData(
                                            "twitter_url",
                                            e.target.value
                                        )
                                    }
                                />
                            </div>

                            <div>
                                <label className="text-sm font-medium">
                                    Pinterest URL
                                </label>

                                <Input
                                    value={data.pinterest_url}
                                    onChange={(e) =>
                                        setData(
                                            "pinterest_url",
                                            e.target.value
                                        )
                                    }
                                />
                            </div>

                            <div>
                                <label className="text-sm font-medium">
                                    TikTok URL
                                </label>

                                <Input
                                    value={data.tiktok_url}
                                    onChange={(e) =>
                                        setData(
                                            "tiktok_url",
                                            e.target.value
                                        )
                                    }
                                />
                            </div>

                            <div>
                                <label className="text-sm font-medium">
                                    Instagram URL
                                </label>

                                <Input
                                    value={data.instagram_url}
                                    onChange={(e) =>
                                        setData(
                                            "instagram_url",
                                            e.target.value
                                        )
                                    }
                                />
                            </div>

                            <div>
                                <label className="text-sm font-medium">
                                    YouTube URL
                                </label>

                                <Input
                                    value={data.youtube_url}
                                    onChange={(e) =>
                                        setData(
                                            "youtube_url",
                                            e.target.value
                                        )
                                    }
                                />
                            </div>

                            <div>
                                <label className="text-sm font-medium">
                                    WhatsApp URL
                                </label>

                                <Input
                                    value={data.whatsapp_url}
                                    onChange={(e) =>
                                        setData(
                                            "whatsapp_url",
                                            e.target.value
                                        )
                                    }
                                />
                            </div>

                        </CardContent>

                    </Card>

                    {/* =======================================================
                        FACEBOOK FOLLOW WIDGET
                    ======================================================== */}

                    <Card>

                        <CardHeader>

                            <CardTitle>

                                Facebook Follow Widget

                            </CardTitle>

                        </CardHeader>

                        <CardContent className="space-y-5">

                            <div>

                                <label className="text-sm font-medium">

                                    Facebook Page URL

                                </label>

                                <Input
                                    placeholder="https://facebook.com/yourpage"
                                    value={data.facebook_page_url}
                                    onChange={(e) =>
                                        setData(
                                            "facebook_page_url",
                                            e.target.value
                                        )
                                    }
                                />

                            </div>

                            <div>

                                <label className="text-sm font-medium">

                                    Facebook Page ID

                                </label>

                                <Input
                                    placeholder="615xxxxxxxxxxxx"
                                    value={data.facebook_page_id}
                                    onChange={(e) =>
                                        setData(
                                            "facebook_page_id",
                                            e.target.value
                                        )
                                    }
                                />

                                <p className="mt-1 text-xs text-muted-foreground">
                                    Optional. Useful for Facebook API features.
                                </p>

                            </div>

                            {/* Live Preview */}

                            {data.facebook_page_url && (

                                <div className="rounded-lg border p-4 bg-muted/20">

                                    <h4 className="mb-3 font-medium">
                                        Live Preview
                                    </h4>

                                    <div
                                        className="fb-page"
                                        data-href={data.facebook_page_url}
                                        data-tabs="timeline"
                                        data-width=""
                                        data-height=""
                                        data-small-header="false"
                                        data-adapt-container-width="true"
                                        data-hide-cover="false"
                                        data-show-facepile="true"
                                    />

                                </div>

                            )}

                        </CardContent>

                    </Card>

                    {/* =======================================================
                        YOUTUBE SUBSCRIBE WIDGET
                    ======================================================== */}

                    <Card>

                        <CardHeader>

                            <CardTitle>

                                YouTube Subscribe Widget

                            </CardTitle>

                        </CardHeader>

                        <CardContent className="space-y-5">

                            <div>

                                <label className="text-sm font-medium">

                                    YouTube Channel ID

                                </label>

                                <Input
                                    placeholder="UCxxxxxxxxxxxxxxxxxxxx"
                                    value={data.youtube_channel_id}
                                    onChange={(e) =>
                                        setData(
                                            "youtube_channel_id",
                                            e.target.value
                                        )
                                    }
                                />

                            </div>

                            <div>

                                <label className="text-sm font-medium">

                                    Layout

                                </label>

                                <select
                                    className="w-full rounded-md border p-2"
                                    value={
                                        data.youtube_subscribe_layout
                                    }
                                    onChange={(e) =>
                                        setData(
                                            "youtube_subscribe_layout",
                                            e.target.value as
                                                | "default"
                                                | "full"
                                        )
                                    }
                                >
                                    <option value="default">
                                        Default
                                    </option>

                                    <option value="full">
                                        Full
                                    </option>

                                </select>

                            </div>

                            <div>

                                <label className="text-sm font-medium">

                                    Theme

                                </label>

                                <select
                                    className="w-full rounded-md border p-2"
                                    value={
                                        data.youtube_subscribe_theme
                                    }
                                    onChange={(e) =>
                                        setData(
                                            "youtube_subscribe_theme",
                                            e.target.value as
                                                | "default"
                                                | "dark"
                                        )
                                    }
                                >
                                    <option value="default">
                                        Default
                                    </option>

                                    <option value="dark">
                                        Dark
                                    </option>

                                </select>

                            </div>

                            <div>

                                <label className="text-sm font-medium">

                                    Subscriber Count

                                </label>

                                <select
                                    className="w-full rounded-md border p-2"
                                    value={
                                        data.youtube_subscribe_count
                                    }
                                    onChange={(e) =>
                                        setData(
                                            "youtube_subscribe_count",
                                            e.target.value as
                                                | "default"
                                                | "hidden"
                                        )
                                    }
                                >
                                    <option value="default">
                                        Show Count
                                    </option>

                                    <option value="hidden">
                                        Hide Count
                                    </option>

                                </select>

                            </div>
                              {/* Live Preview */}

                              {data.youtube_channel_id && (

                                  <div className="rounded-lg border p-4 bg-muted/20">

                                      <h4 className="mb-3 font-medium">
                                          Live Preview
                                      </h4>

                                      <div
                                          className="g-ytsubscribe"
                                          data-channelid={data.youtube_channel_id}
                                          data-layout={data.youtube_subscribe_layout}
                                          data-theme={data.youtube_subscribe_theme}
                                          data-count={data.youtube_subscribe_count}
                                      />

                                  </div>

                              )}

                        </CardContent>

                    </Card>

                    <Button disabled={processing} size="lg">

                        {processing
                            ? "Saving..."
                            : "Save Social Connections"}

                    </Button>

                </form>

            </div>
        </AppLayout>
    )
}