<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return $this->redirectAuthenticatedUser($request);
        }

        return view('pages.auth.login');
    }

    public function register(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return $this->redirectAuthenticatedUser($request);
        }

        return view('pages.auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:32', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        ]);

        $user = User::query()->create([
            'username' => trim($validated['username']),
            'email' => strtolower(trim($validated['email'])),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('passkeys.manage')
            ->with('status', 'Account created. Add your first passkey to finish setup.');
    }

    public function manage(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('pages.auth.passkeys', [
            'passkeys' => $user->passkeys()->latest()->get(),
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function redirectAuthenticatedUser(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return redirect()->route(
            $user->hasPasskeysEnabled() ? 'home' : 'passkeys.manage'
        );
    }
}
