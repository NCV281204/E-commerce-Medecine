<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Enums\RolesEnum;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     * 
     * @param \Illuminate\Http\Request  $request
     * @return \Inertia\Response
     */
    public function edit(Request $request): Response
    {
        // Check if user is customer and render web profile view
        if ($request->user()->hasRole(RolesEnum::CUSTOMER->value)) {
            return Inertia::render('Profile/CustomerEdit', [
                'mustVerifyEmail'   => $request->user() instanceof MustVerifyEmail,
                'status'            => session('status'),
            ]);
        }

        // For admin users, show dashboard profile view
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail'   => $request->user() instanceof MustVerifyEmail,
            'status'            => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     * 
     * @param \App\Http\Requests\ProfileUpdateRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit');
    }

    /**
     * Update the user's avatar.
     * 
     * @param \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'avatar' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
            ]);

            $user = $request->user();

            if (!$request->hasFile('avatar')) {
                return Redirect::back()->withErrors(['avatar' => 'No file was uploaded.']);
            }

            $file = $request->file('avatar');

            // Delete old avatar if exists
            if ($user->avatar) {
                try {
                    Storage::disk('public')->delete($user->avatar);
                } catch (\Exception $e) {
                    // Log but don't fail if old avatar can't be deleted
                    \Log::warning('Could not delete old avatar: ' . $e->getMessage());
                }
            }

            // Store new avatar
            $avatarPath = $file->store('avatars', 'public');
            
            if (!$avatarPath) {
                return Redirect::back()->withErrors(['avatar' => 'Failed to store the uploaded file.']);
            }

            $user->avatar = $avatarPath;
            $user->save();

            return Redirect::route('profile.edit')->with('status', 'avatar-updated');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return Redirect::back()->withErrors($e->errors());
        } catch (\Exception $e) {
            \Log::error('Avatar upload error: ' . $e->getMessage());
            return Redirect::back()->withErrors(['avatar' => 'An error occurred while uploading the avatar. Please try again.']);
        }
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
