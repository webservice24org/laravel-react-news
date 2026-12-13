<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SocialConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class SocialConnectionController extends Controller
{
    public function index()
    {
        $social = SocialConnection::first();

        return Inertia::render('Admin/SocialConnections/Index', [
            'social' => $social,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([

            /*
            |--------------------------------------------------------------------------
            | Social Links
            |--------------------------------------------------------------------------
            */

            'facebook_url' => ['nullable', 'url', 'max:255'],
            'twitter_url' => ['nullable', 'url', 'max:255'],
            'pinterest_url' => ['nullable', 'url', 'max:255'],
            'tiktok_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
            'whatsapp_url' => ['nullable', 'url', 'max:255'],

            /*
            |--------------------------------------------------------------------------
            | Facebook Widget
            |--------------------------------------------------------------------------
            */

            'facebook_page_url' => ['nullable', 'url', 'max:255'],
            'facebook_page_id' => ['nullable', 'string', 'max:255'],

            /*
            |--------------------------------------------------------------------------
            | YouTube Subscribe Widget
            |--------------------------------------------------------------------------
            */

            'youtube_channel_id' => ['nullable', 'string', 'max:255'],

            'youtube_subscribe_layout' => [
                'required',
                'in:default,full',
            ],

            'youtube_subscribe_theme' => [
                'required',
                'in:default,dark',
            ],

            'youtube_subscribe_count' => [
                'required',
                'in:default,hidden',
            ],

        ]);

        SocialConnection::updateOrCreate(
            ['id' => 1],
            $data
        );

        Cache::forget('frontend.socials');

        return back()->with(
            'success',
            'Social connections saved successfully.'
        );
    }
}
