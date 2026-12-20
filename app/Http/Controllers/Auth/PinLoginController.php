<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PinLoginController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Show the PC-style numeric PIN login view.
     */
    public function showPinLogin(): View
    {
        $pinUsers = self::getPinUsers();

        return view('auth.login-pin', [
            'pinUsers' => $pinUsers,
        ]);
    }

    /**
     * Authenticate a user using their profile selection and 4-6 digit PIN.
     */
    public function login(Request $request): RedirectResponse
    {
        if (! Schema::hasColumn('users', 'pin')) {
            return redirect()->route('login', ['mode' => 'password'])
                ->withErrors(['email' => 'PIN login is not enabled in the database yet. Please run migrations first.']);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'pin' => ['required', 'string', 'regex:/^\d{4,6}$/'],
        ], [
            'user_id.required' => 'Please select your account first.',
            'pin.required' => 'Please enter your PIN.',
            'pin.regex' => 'PIN must be 4 to 6 digits.',
        ]);

        $throttleKey = 'pin-login:' . $validated['user_id'] . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput(['user_id' => $validated['user_id']])
                ->withErrors(['pin' => "Too many failed PIN attempts. Please wait {$seconds} seconds or sign in with password."]);
        }

        $user = User::find($validated['user_id']);

        if (! $user || ! $user->pin || ! Hash::check($validated['pin'], $user->pin)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput(['user_id' => $validated['user_id']])
                ->withErrors(['pin' => 'Incorrect PIN. Please try again.']);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember', true));
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    /**
     * Safely fetch users who have configured a quick login PIN.
     */
    public static function getPinUsers()
    {
        if (! Schema::hasColumn('users', 'pin')) {
            return collect();
        }

        $columns = ['id', 'name', 'updated_at'];
        if (Schema::hasColumn('users', 'profile_photo')) {
            $columns[] = 'profile_photo';
        }

        return User::whereNotNull('pin')
            ->orderBy('name')
            ->get($columns);
    }
}
