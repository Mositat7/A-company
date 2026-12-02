<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): RedirectResponse
    {
        if ($request->session()->get('admin_authenticated')) {
            return redirect()->route('admin.index');
        }

        $key = 'admin-login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'password' => 'چند ثانیه صبر کنید و دوباره تلاش کنید. ('.$seconds.' ثانیه)',
            ]);
        }

        $hash = (string) config('catalogue.admin_password_hash');

        // password_verify detects the hash algorithm (bcrypt, argon2id, ...)
        // instead of relying on the configured hasher, which used to throw.
        if ($hash === '' || ! password_verify((string) $request->validated('password'), $hash)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'password' => 'رمز واردشده درست نیست.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('admin_authenticated', true);

        return redirect()->intended(route('admin.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.index');
    }
}
