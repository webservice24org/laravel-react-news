<?php

namespace App\Services\User;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class UserProfileService
{
    /**
     * Create or Update a user's profile.
     */
    public function update(
        User $user,
        Request $request
    ): UserProfile {

        $validated = $request->validate([

            'profile_photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
            ],

            'address' => [
                'nullable',
                'string',
                'max:255',
            ],

            'about' => [
                'nullable',
                'string',
            ],

            'dob' => [
                'nullable',
                'date',
            ],

            'nid_number' => [
                'nullable',
                'string',
                'max:50',
            ],

            'mobile_number' => [
                'nullable',
                'string',
                'max:20',
            ],

        ]);

        /*
        |--------------------------------------------------------------------------
        | Profile Photo
        |--------------------------------------------------------------------------
        */

        if ($request->hasFile('profile_photo')) {

            if ($user->profile?->profile_photo) {

                Storage::disk('public')->delete(
                    $user->profile->profile_photo
                );

            }

            $manager = new ImageManager(
                new Driver
            );

            $image = $manager
                ->read($request->file('profile_photo'))
                ->toWebp(80);

            $path = 'profile_photos/'.uniqid().'.webp';

            Storage::disk('public')->put(
                $path,
                (string) $image
            );

            $validated['profile_photo'] = $path;

        } else {

            $validated['profile_photo'] =
                $user->profile?->profile_photo;

        }

        return UserProfile::updateOrCreate(

            [
                'user_id' => $user->id,
            ],

            $validated

        );
    }
}
