<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminSessionController extends Controller
{
    public function create(): View
    {
        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $identifiants = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'login.required' => 'Veuillez saisir votre identifiant.',
            'login.string' => 'Identifiant invalide.',
            'login.max' => 'Identifiant invalide.',
            'password.required' => 'Veuillez saisir votre mot de passe.',
            'password.string' => 'Mot de passe invalide.',
            'password.max' => 'Mot de passe invalide.',
        ]);

        $cleCompte = 'admin-login:'.hash('sha256', Str::lower($identifiants['login']).'|'.$request->ip());
        $cleAdresse = 'admin-login-ip:'.hash('sha256', $request->ip());

        if (RateLimiter::tooManyAttempts($cleCompte, 5) || RateLimiter::tooManyAttempts($cleAdresse, 30)) {
            throw ValidationException::withMessages([
                'login' => 'Trop de tentatives. Veuillez réessayer dans une minute.',
            ]);
        }

        $guard = Auth::guard('admin');

        if (! $guard->validate($identifiants)) {
            RateLimiter::hit($cleCompte, 60);
            RateLimiter::hit($cleAdresse, 60);

            throw ValidationException::withMessages([
                'login' => 'Identifiant ou mot de passe incorrect.',
            ]);
        }

        $guard->login($guard->getLastAttempted());
        RateLimiter::clear($cleCompte);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
