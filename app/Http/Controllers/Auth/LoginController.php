<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/dashboard';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    /**
     * Show the simplified PIN login by default when at least one user has a PIN,
     * falling back to email/password when requested or when no PINs are configured.
     */
    public function showLoginForm(Request $request)
    {
        $pinUsers = PinLoginController::getPinUsers();
        $forcePasswordMode = $request->query('mode') === 'password'
            || session()->has('errors') && (session('errors')->has('email') || session('errors')->has('password'))
            || old('email') !== null;

        if (! $forcePasswordMode && $pinUsers->isNotEmpty()) {
            return view('auth.login-pin', [
                'pinUsers' => $pinUsers,
            ]);
        }

        return view('auth.login', [
            'hasPinUsers' => $pinUsers->isNotEmpty(),
        ]);
    }
}
