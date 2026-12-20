<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SyncApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SyncAuthController extends Controller
{
    public function ping(): JsonResponse
    {
        return response()->json([
            'status'      => 'ok',
            'app'         => config('app.name', 'Finance Core'),
            'server_time' => now()->utc()->format('Y-m-d\TH:i:s.u\Z'),
        ]);
    }

    public function pinUsers(): JsonResponse
    {
        if (! Schema::hasColumn('users', 'pin')) {
            return response()->json([]);
        }

        $users = User::whereNotNull('pin')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'profile_photo', 'updated_at'])
            ->map(static fn (User $user): array => [
                'id'                => $user->id,
                'name'              => $user->name,
                'email'             => $user->email,
                'initials'          => $user->initials,
                'profile_photo_url' => $user->profile_photo_url,
            ]);

        return response()->json($users);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'       => ['nullable', 'email', 'required_without:user_id'],
            'user_id'     => ['nullable', 'integer', 'exists:users,id', 'required_without:email'],
            'password'    => ['nullable', 'string', 'required_without:pin'],
            'pin'         => ['nullable', 'string', 'regex:/^\d{4,6}$/', 'required_without:password'],
            'device_id'   => ['required', 'string', 'max:100'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user = ! empty($validated['user_id'])
            ? User::find($validated['user_id'])
            : User::where('email', $validated['email'])->first();

        if (! $user) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        $throttleKey = 'sync-login:' . $user->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => "Too many failed attempts. Try again in {$seconds} seconds.",
            ], 429);
        }

        $authenticated = false;
        if (! empty($validated['password'])) {
            $authenticated = Hash::check($validated['password'], $user->password);
        } elseif (! empty($validated['pin']) && Schema::hasColumn('users', 'pin') && $user->pin) {
            $authenticated = Hash::check($validated['pin'], $user->pin);
        }

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, 60);

            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        RateLimiter::clear($throttleKey);

        $plainToken = Str::random(64);

        SyncApiToken::where('user_id', $user->id)
            ->where('device_id', $validated['device_id'])
            ->delete();

        SyncApiToken::create([
            'user_id'      => $user->id,
            'device_id'    => $validated['device_id'],
            'device_name'  => $validated['device_name'] ?? null,
            'token_hash'   => hash('sha256', $plainToken),
            'last_used_at' => now(),
        ]);

        return response()->json([
            'token'       => $plainToken,
            'server_time' => now()->utc()->format('Y-m-d\TH:i:s.u\Z'),
            'user'        => [
                'id'                => $user->id,
                'name'              => $user->name,
                'email'             => $user->email,
                'initials'          => $user->initials,
                'profile_photo_url' => $user->profile_photo_url,
                'has_pin'           => Schema::hasColumn('users', 'pin') ? $user->hasPin() : false,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var SyncApiToken|null $token */
        $token = $request->attributes->get('sync_token');
        $token?->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}
