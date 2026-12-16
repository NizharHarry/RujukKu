<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/*
|--------------------------------------------------------------------------
| WEB AUTHENTICATION (HEALTHCARE DASHBOARD)
|--------------------------------------------------------------------------
|
| Login berbasis sesi untuk petugas (admin & dokter) di dashboard web.
| Pasien menggunakan aplikasi mobile (token Sanctum), bukan dashboard ini.
|
*/

class WebAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('healthcare.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak valid.',
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->isStaff()) {
            $this->endSession($request);

            throw ValidationException::withMessages([
                'email' => 'Dashboard hanya untuk petugas. Pasien silakan gunakan aplikasi mobile RujukKu.',
            ]);
        }

        if ($user->isDoctor() && (! $user->facility || ! $user->facility->is_active)) {
            $this->endSession($request);

            throw ValidationException::withMessages([
                'email' => 'Fasilitas akun Dokter tidak aktif.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('healthcare.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->endSession($request);

        return redirect()->route('login');
    }

    private function endSession(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
