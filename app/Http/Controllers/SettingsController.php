<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class SettingsController extends Controller
{
    /**
     * Return the authenticated user's PIN configuration status.
     */
    public function pinStatus(Request $request): JsonResponse
    {
        $user = $request->user();
        $hasColumn = Schema::hasColumn('users', 'pin');

        return response()->json([
            'migration_ready' => $hasColumn,
            'has_pin' => $hasColumn ? $user->hasPin() : false,
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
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
            'pin' => ['required', 'string', 'regex:/^\d{4,6}$/', 'confirmed'],
        ], [
            'pin.regex' => 'PIN must be 4 to 6 numeric digits.',
            'pin.confirmed' => 'PIN confirmation does not match.',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect.',
                'errors' => [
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
                'errors' => [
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
