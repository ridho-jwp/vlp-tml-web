<?php

namespace App\Http\Controllers;

use App\Models\M_ActivityLog;
use App\Models\M_Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class C_Auth extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }

        return view('auth.V_login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email');
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        M_ActivityLog::record('login', "User {$user->name} login", $user->id);

        return $this->redirectByRole($user->role);
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            M_ActivityLog::record('logout', 'User '.Auth::user()->name.' logout', Auth::id());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectByRole(?M_Role $role): RedirectResponse
    {
        if ($role?->slug === 'superadmin') {
            return redirect()->route('superadmin.dashboard');
        }

        return match ($role?->role_type) {
            M_Role::TYPE_ADMIN => redirect()->route('admin.dashboard'),
            M_Role::TYPE_MITRAKERJA => redirect()->route('mitrakerja.dashboard'),
            default => $this->forceLogoutToLogin(),
        };
    }

    private function forceLogoutToLogin(): RedirectResponse
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    }
}
