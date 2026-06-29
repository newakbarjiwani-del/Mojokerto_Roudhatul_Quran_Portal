<?php

namespace App\Http\Controllers;

use App\Models\CyberKey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman login portal.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.login', [
            'portalName' => config('portal.name'),
        ]);
    }

    /**
     * Proses login terhadap tabel cyber_key (database Mahad Tahfidz).
     *
     * Password pada tabel tersebut disimpan dalam bentuk hash MD5, sehingga
     * verifikasi dilakukan manual lalu sesi dibuat dengan Auth::login().
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = CyberKey::where('users', $request->input('username'))->first();

        if (! $user || ! $this->passwordMatches($request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi salah.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('portal.dashboard'));
    }

    /**
     * Cocokkan password input dengan hash MD5 yang tersimpan.
     */
    private function passwordMatches(string $input, ?string $stored): bool
    {
        if ($stored === null || $stored === '') {
            return false; // Akun tanpa password tidak boleh login.
        }

        return hash_equals(strtolower($stored), md5($input));
    }

    /**
     * Logout.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
