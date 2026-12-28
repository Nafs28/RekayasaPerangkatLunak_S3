<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if ($user = $request->user()) {
            return redirect($user->isManager() ? route('manager.dashboard') : route('admin.dashboard'));
        }

        $selectedRole = $request->query('role', 'petugas');
        if (! in_array($selectedRole, [User::ROLE_PETUGAS, User::ROLE_MANAGER], true)) {
            $selectedRole = User::ROLE_PETUGAS;
        }

        return view('auth.login', [
            'selectedRole' => $selectedRole,
        ]);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'portal_role' => ['nullable', 'in:petugas,manager'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::query()->where('email', trim($validated['email']))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password_hash)) {
            return back()
                ->withInput($request->only('email', 'portal_role'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        if (! $user->isActive()) {
            return back()
                ->withInput($request->only('email', 'portal_role'))
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan oleh pengelola dan tidak dapat login.']);
        }

        if (! empty($validated['portal_role']) && $user->role !== $validated['portal_role']) {
            return back()
                ->withInput($request->only('email', 'portal_role'))
                ->withErrors(['email' => 'Akun ini terdaftar dengan peran '.ucfirst($user->role).'. Silakan pilih tab peran yang sesuai.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(
            $user->isManager() ? route('manager.dashboard') : route('admin.dashboard')
        );
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari portal pengelola.');
    }
}
