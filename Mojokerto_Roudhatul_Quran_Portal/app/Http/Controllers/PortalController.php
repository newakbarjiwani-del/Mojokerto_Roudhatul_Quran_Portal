<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PortalController extends Controller
{
    /**
     * Dashboard portal berisi daftar menu aplikasi.
     */
    public function index()
    {
        return view('portal.dashboard', [
            'portalName' => config('portal.name'),
            'apps' => config('portal.apps'),
        ]);
    }

    /**
     * Jembatan SSO menuju aplikasi Absensi.
     *
     * Portal bertindak sebagai Identity Provider: membuat token bertanda
     * tangan yang berisi identitas pengguna, lalu mengarahkan pengguna ke
     * halaman login Absensi dengan membawa token tersebut. Aplikasi Absensi
     * dapat memverifikasi token menggunakan secret yang sama.
     */
    public function absensiSso(Request $request)
    {
        $app = config('portal.apps.absensi');

        $user = $request->user();

        $payload = [
            'iss' => config('portal.name'),
            'sub' => optional($user)->getAuthIdentifier(),
            'username' => optional($user)->users,
            'name' => optional($user)->name,
            'role' => optional($user)->role,
            'iat' => now()->timestamp,
            'exp' => now()->addSeconds(config('portal.sso.ttl'))->timestamp,
        ];

        $token = $this->signToken($payload);

        $target = $app['url'] . (str_contains($app['url'], '?') ? '&' : '?')
            . http_build_query(['sso' => 1, 'token' => $token]);

        return redirect()->away($target);
    }

    /**
     * Membuat token SSO sederhana: payload base64url + signature HMAC.
     */
    private function signToken(array $payload): string
    {
        $body = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $signature = hash_hmac('sha256', $body, config('portal.sso.secret'));

        return $body . '.' . $signature;
    }
}
