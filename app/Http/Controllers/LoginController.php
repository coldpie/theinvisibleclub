<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Signs in the site's one editor, whose email and password live in the environment.
 */
class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = (string) config('admin.email');
        $password = (string) config('admin.password');

        $valid = $email !== '' && $password !== ''
            && Str::lower($credentials['email']) === Str::lower($email)
            && hash_equals($password, $credentials['password']);

        if (! $valid) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'That email and password do not match.']);
        }

        $user = User::firstOrCreate(
            ['email' => Str::lower($email)],
            ['name' => config('site.name'), 'password' => Str::random(64)],
        );

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('entries.create'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
