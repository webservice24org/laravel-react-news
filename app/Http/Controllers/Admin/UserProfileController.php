<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\User\UserProfileService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserProfileController extends Controller
{
    public function __construct(
        protected UserProfileService $profileService
    ) {}

    /**
     * Edit User Profile
     */
    public function edit(User $user)
    {
        $user->load([
            'profile',
            'roles',
        ]);

        return Inertia::render(
            'Admin/Users/EditUserProfile',
            [
                'user' => $user,
            ]
        );
    }

    /**
     * Update User Profile
     */
    public function update(
        Request $request,
        User $user
    ) {

        $this->profileService->update(
            $user,
            $request
        );

        return back()->with(
            'success',
            'User profile updated successfully.'
        );
    }
}
