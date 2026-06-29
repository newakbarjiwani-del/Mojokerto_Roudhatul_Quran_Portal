<?php
/**
 * =============================================================================
 *  SSO HANDLER UNTUK APLIKASI PRESENSI / ABSENSI
 *  Aplikasi Absensi: https://presensi-raudhatulquran.smartpayment.co.id/login.php
 * =============================================================================
 *
 *  CARA PAKAI (pilih salah satu):
 *
 *  A. Sebagai endpoint terpisah (PALING MUDAH):
 *     1. Upload file ini ke folder aplikasi absensi, mis:
 *        https://presensi-raudhatulquran.smartpayment.co.id/sso.php
 *     2. Di Portal, ubah ABSENSI_SSO_URL pada .env menjadi URL sso.php:
 *        ABSENSI_SSO_URL=https://presensi-raudhatulquran.smartpayment.co.id/sso.php
 *     3. Selesai. Alur: Portal -> sso.php (verifikasi + buat sesi) -> dashboard Absensi.
 *
 *  B. Disisipkan ke dalam login.php Absensi:
 *     https://presensi-raudhatulquran.smartpayment.co.id/login.php
 *     Salin bagian "CONFIG" + fungsi verify_sso_token() + blok "PROSES SSO"
 *     ke BARIS PALING ATAS login.php (sebelum ada output HTML apa pun).
 *
 *  PENTING:
 *  - SSO_SHARED_SECRET di sini HARUS sama PERSIS dengan SSO_SHARED_SECRET
 *    pada file .env Portal.
 *  - File ini tidak boleh menghasilkan output (echo/HTML/spasi) sebelum
 *    header('Location: ...') dipanggil.
 *
 *  Format token dari portal:
 *      token = base64url(json(payload)) . "." . hmac_sha256(body, secret)
 *  payload: iss, sub (username), username, name (ket), role (kel), iat, exp
 * =============================================================================
 */

/* =============================================================================
 |  1) CONFIG  -- SESUAIKAN BAGIAN INI SAJA
 * ============================================================================= */

// (a) Secret bersama. WAJIB sama dengan di .env Portal.
define('SSO_SHARED_SECRET', 'ganti-dengan-secret-yang-aman');

// (b) Koneksi database Absensi (DB milik presensi sendiri).
//     Isi sesuai kredensial database aplikasi presensi Anda.
define('ABS_DB_HOST', 'localhost');
define('ABS_DB_NAME', 'nama_database_presensi');   // <-- ganti
define('ABS_DB_USER', 'root');                     // <-- ganti
define('ABS_DB_PASS', '');                         // <-- ganti

// (c) Tabel & kolom pengguna di DB presensi.
define('ABS_USER_TABLE', 'users');        // <-- nama tabel akun presensi
define('ABS_USER_USERNAME_COL', 'username'); // <-- kolom username
define('ABS_USER_ID_COL', 'id');          // <-- kolom primary key

// (d) Halaman tujuan setelah berhasil login & kalau gagal.
define('ABS_HOME_URL', 'index.php');      // dashboard presensi
define('ABS_LOGIN_URL', 'login.php');     // halaman login presensi

/* =============================================================================
 |  2) FUNGSI VERIFIKASI TOKEN  -- tidak perlu diubah
 * ============================================================================= */

function verify_sso_token(string $token): ?array
{
    // Token terdiri dari "body.signature".
    $parts = explode('.', $token);
    if (count($parts) !== 2) {
        return null;
    }

    [$body, $signature] = $parts;

    // Hitung ulang signature dan bandingkan secara aman (anti timing attack).
    $expected = hash_hmac('sha256', $body, SSO_SHARED_SECRET);
    if (!hash_equals($expected, $signature)) {
        return null; // Tanda tangan tidak cocok -> token palsu/diubah.
    }

    // Decode payload (base64url -> json).
    $json = base64_decode(strtr($body, '-_', '+/'));
    $payload = json_decode($json, true);
    if (!is_array($payload)) {
        return null;
    }

    // Cek masa berlaku token.
    if (!isset($payload['exp']) || time() > (int) $payload['exp']) {
        return null; // Token kedaluwarsa.
    }

    return $payload;
}

/* =============================================================================
 |  3) PROSES SSO  -- jalankan saat ada ?sso=1&token=...
 * ============================================================================= */

if (isset($_GET['sso']) && $_GET['sso'] == '1' && !empty($_GET['token'])) {

    $payload = verify_sso_token($_GET['token']);

    if ($payload === null) {
        // Token tidak valid / kedaluwarsa -> kembali ke login manual.
        header('Location: ' . ABS_LOGIN_URL . '?sso_error=1');
        exit;
    }

    $username = $payload['username'] ?? $payload['sub'] ?? null;

    // ---------------------------------------------------------------------
    // Cocokkan username ke tabel pengguna presensi (DB milik sendiri).
    // ---------------------------------------------------------------------
    try {
        $pdo = new PDO(
            'mysql:host=' . ABS_DB_HOST . ';dbname=' . ABS_DB_NAME . ';charset=utf8mb4',
            ABS_DB_USER,
            ABS_DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $sql = 'SELECT * FROM ' . ABS_USER_TABLE
             . ' WHERE ' . ABS_USER_USERNAME_COL . ' = ? LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (\Throwable $e) {
        header('Location: ' . ABS_LOGIN_URL . '?sso_error=db');
        exit;
    }

    if (!$user) {
        // Akun belum terdaftar di sistem presensi.
        header('Location: ' . ABS_LOGIN_URL . '?sso_error=notfound');
        exit;
    }

    // ---------------------------------------------------------------------
    // BUAT SESI LOGIN PRESENSI.
    // Samakan NAMA variabel sesi di bawah dengan yang dipakai login.php
    // presensi Anda (cek di login.php presensi, baris setelah login sukses).
    // ---------------------------------------------------------------------
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['user_id']   = $user[ABS_USER_ID_COL] ?? null;
    $_SESSION['username']  = $user[ABS_USER_USERNAME_COL] ?? $username;
    $_SESSION['user_name'] = $payload['name'] ?? null;
    $_SESSION['role']      = $payload['role'] ?? ($user['role'] ?? null);
    $_SESSION['login_via'] = 'sso_portal';
    // contoh tambahan jika login.php presensi memakai penanda lain:
    // $_SESSION['logged_in'] = true;

    header('Location: ' . ABS_HOME_URL);
    exit;
}

/* =============================================================================
 |  CATATAN:
 |  - Jika file ini dipakai sebagai sso.php (cara A), tidak perlu kode lain.
 |  - Jika disisipkan ke login.php (cara B), biarkan kode form login presensi
 |    berjalan seperti biasa di bawah blok ini. Tangkap ?sso_error=... untuk
 |    menampilkan pesan, contoh:
 |        if (isset($_GET['sso_error'])) { echo 'Login SSO gagal, silakan login manual.'; }
 * ============================================================================= */
