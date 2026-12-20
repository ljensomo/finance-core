<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    private function formatUserPayload(User $user): array
    {
        return [
            'name'              => $user->name,
            'email'             => $user->email,
            'initials'          => $user->initials,
            'profile_photo_url' => $user->profile_photo_url,
        ];
    }

    /**
     * Return the authenticated user's profile and PIN configuration status.
     */
    public function pinStatus(Request $request): JsonResponse
    {
        $user = $request->user();
        $hasPinColumn = Schema::hasColumn('users', 'pin');
        $hasPhotoColumn = Schema::hasColumn('users', 'profile_photo');

        return response()->json([
            'migration_ready'         => $hasPinColumn,
            'profile_migration_ready' => $hasPhotoColumn,
            'has_pin'                 => $hasPinColumn ? $user->hasPin() : false,
            'user'                    => $this->formatUserPayload($user),
        ]);
    }

    /**
     * Update the authenticated user's profile name, email, and profile image.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $hasPhotoColumn = Schema::hasColumn('users', 'profile_photo');

        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'photo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'name.required'  => 'Please enter your name.',
            'email.required' => 'Please enter your email address.',
            'email.email'    => 'Please enter a valid email address.',
            'email.unique'   => 'This email address is already in use.',
            'photo.image'    => 'Profile photo must be an image file.',
            'photo.mimes'    => 'Profile photo must be a JPG, PNG, WEBP, or GIF file.',
            'photo.max'      => 'Profile photo must not exceed 2 MB.',
        ]);

        if (($request->hasFile('photo') || $request->boolean('remove_photo')) && ! $hasPhotoColumn) {
            return response()->json([
                'message' => 'Profile photo column is missing. Please run php artisan migrate first.',
            ], 422);
        }

        $user->name = trim($validated['name']);
        $user->email = trim($validated['email']);

        if ($hasPhotoColumn) {
            $removeRequested = $request->boolean('remove_photo');
            $oldPhoto = $user->profile_photo;

            if ($request->hasFile('photo')) {
                $directory = public_path('uploads/avatars');
                if (! File::isDirectory($directory)) {
                    File::makeDirectory($directory, 0755, true);
                }

                $file = $request->file('photo');
                $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
                $filename = 'avatar_' . $user->id . '_' . time() . '_' . Str::random(6) . '.' . $ext;
                $file->move($directory, $filename);

                $this->deleteAvatarFile($oldPhoto);
                $user->profile_photo = 'uploads/avatars/' . $filename;
            } elseif ($removeRequested && $oldPhoto) {
                $this->deleteAvatarFile($oldPhoto);
                $user->profile_photo = null;
            }
        }

        $user->save();
        $user->refresh();

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user'    => $this->formatUserPayload($user),
        ]);
    }

    private function deleteAvatarFile(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }

        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (! str_starts_with($clean, 'uploads/avatars/')) {
            return;
        }

        $fullPath = public_path($clean);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }

    /**
     * Set or update the authenticated user's 4-6 digit quick login PIN.
     */
    public function updatePin(Request $request): JsonResponse
    {
        if (! Schema::hasColumn('users', 'pin')) {
            return response()->json([
                'message' => 'PIN column is missing. Please run database migrations first.',
            ], 422);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'pin'              => ['required', 'string', 'regex:/^\d{4,6}$/', 'confirmed'],
        ], [
            'pin.regex'     => 'PIN must be 4 to 6 numeric digits.',
            'pin.confirmed' => 'PIN confirmation does not match.',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect.',
                'errors'  => [
                    'current_password' => ['Current password is incorrect.'],
                ],
            ], 422);
        }

        $user->pin = Hash::make($validated['pin']);
        $user->save();

        return response()->json([
            'message' => 'Quick Login PIN saved successfully.',
            'has_pin' => true,
        ]);
    }

    /**
     * Remove the authenticated user's quick login PIN.
     */
    public function removePin(Request $request): JsonResponse
    {
        if (! Schema::hasColumn('users', 'pin')) {
            return response()->json([
                'message' => 'PIN column is missing.',
            ], 422);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect.',
                'errors'  => [
                    'current_password' => ['Current password is incorrect.'],
                ],
            ], 422);
        }

        $user->pin = null;
        $user->save();

        return response()->json([
            'message' => 'Quick Login PIN has been removed.',
            'has_pin' => false,
        ]);
    }
}
