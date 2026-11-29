<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();
        // last_login_at tidak ada di $fillable, jadi pakai forceFill agar benar-benar tersimpan.
        $user->forceFill(['last_login_at' => now()])->save();

        ActivityLog::catat($user->id, 'Login', $user->name . ' (' . $user->role . ') login ke sistem');

        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'konsultan' => redirect()->route('konsultan.dashboard'),
            default => redirect()->route('audiens.dashboard'),
        };
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}