# Panduan SSO Portal → Absensi Radhatul Quran

Dokumen ini menjelaskan cara menghubungkan **Portal Roudhatul Quran Mojokerto** dengan **Sistem Absensi** agar pengguna yang sudah login di portal bisa masuk ke absensi tanpa mengetik username/password lagi.

| Komponen | URL |
|----------|-----|
| Portal | Aplikasi Laravel (lokal / server Anda) |
| Absensi | https://presensi-raudhatulquran.smartpayment.co.id/login.php |
| Jembatan SSO Portal | `{PORTAL_URL}/sso/absensi` |

---

## 1. Alur SSO (ringkas)

```
[Pengguna login di Portal]
        ↓
[Klik menu "Absensi" di dashboard]
        ↓
[Portal membuat token bertanda tangan HMAC]
        ↓
[Redirect ke Absensi dengan ?sso=1&token=...]
        ↓
[Absensi memverifikasi token + cocokkan username ke DB]
        ↓
[Absensi membuat sesi login → masuk dashboard]
```

Portal bertindak sebagai **Identity Provider (IdP)**. Absensi bertindak sebagai **Service Provider (SP)** yang menerima identitas lewat token.

---

## 2. Konfigurasi di sisi Portal

### File `.env`

Pastikan nilai berikut sudah benar:

```env
PORTAL_NAME="Portal Roudhatul Quran Mojokerto"

# URL tujuan setelah token dibuat (login.php atau sso.php — lihat bagian 3)
ABSENSI_SSO_URL=https://presensi-raudhatulquran.smartpayment.co.id/login.php

# Secret bersama — HARUS sama dengan yang dipakai di server absensi
SSO_SHARED_SECRET=ganti-dengan-secret-yang-aman-dan-panjang

# Masa berlaku token (detik). Default 300 = 5 menit
SSO_TOKEN_TTL=300
```

Setelah mengubah `.env`, jalankan:

```bash
php artisan config:clear
```

### Sumber akun login portal

Login portal memvalidasi user dari tabel `cyber_key` (database Mahad Tahfidz). Field yang dikirim ke absensi lewat token:

| Field token | Sumber di portal |
|-------------|------------------|
| `sub` | Username (`users`) |
| `username` | Username (`users`) |
| `name` | Nama (`ket`) |
| `role` | Role/kelompok (`kel`) |
| `iss` | Nama portal |
| `iat` | Waktu dibuat (unix timestamp) |
| `exp` | Waktu kedaluwarsa (unix timestamp) |

---

## 3. Konfigurasi di sisi Absensi (presensi-raudhatulquran.smartpayment.co.id)

Gunakan file referensi: **`docs/sso/absensi_sso_verify.php`**

Salin ke server absensi, lalu pilih **salah satu** cara di bawah.

### Cara A — File `sso.php` terpisah (disarankan)

1. Upload `absensi_sso_verify.php` ke folder absensi sebagai:
   ```
   https://presensi-raudhatulquran.smartpayment.co.id/sso.php
   ```
2. Edit blok **CONFIG** di `sso.php` (database absensi, nama tabel user, URL redirect).
3. Ubah `.env` portal:
   ```env
   ABSENSI_SSO_URL=https://presensi-raudhatulquran.smartpayment.co.id/sso.php
   ```
4. Alur: Portal → `sso.php` → verifikasi → buat sesi → redirect ke dashboard absensi.

### Cara B — Sisipkan ke `login.php` yang sudah ada

1. Buka `https://presensi-raudhatulquran.smartpayment.co.id/login.php` di server.
2. Salin ke **baris paling atas** (sebelum `session_start()` atau output HTML):
   - Blok CONFIG
   - Fungsi `verify_sso_token()`
   - Blok PROSES SSO (`if (isset($_GET['sso']) ...`)
3. Biarkan `.env` portal tetap:
   ```env
   ABSENSI_SSO_URL=https://presensi-raudhatulquran.smartpayment.co.id/login.php
   ```
4. Token akan diproses langsung saat user diarahkan ke `login.php?sso=1&token=...`

---

## 4. Yang wajib disesuaikan di server absensi

Buka `sso.php` atau `login.php` dan isi bagian CONFIG:

```php
// Secret — SAMA PERSIS dengan SSO_SHARED_SECRET di .env portal
define('SSO_SHARED_SECRET', 'ganti-dengan-secret-yang-aman-dan-panjang');

// Database absensi (milik aplikasi presensi sendiri)
define('ABS_DB_HOST', 'localhost');
define('ABS_DB_NAME', 'nama_database_absensi');
define('ABS_DB_USER', 'root');
define('ABS_DB_PASS', 'password_db');

// Tabel & kolom user absensi
define('ABS_USER_TABLE', 'users');
define('ABS_USER_USERNAME_COL', 'username');
define('ABS_USER_ID_COL', 'id');

// Redirect setelah sukses / gagal
define('ABS_HOME_URL', 'index.php');   // atau dashboard.php
define('ABS_LOGIN_URL', 'login.php');
```

### Samakan variabel sesi dengan `login.php` absensi

Setelah login manual biasa di absensi, cek baris `$_SESSION[...] = ...`. Nama variabel di blok SSO **harus sama**.

Contoh jika absensi memakai:

```php
$_SESSION['admin_id'] = $user['id'];
$_SESSION['admin_user'] = $user['username'];
```

Maka sesuaikan di bagian "BUAT SESI LOGIN PRESENSI" pada file SSO.

### Mapping username portal ↔ absensi

Username dari portal (`cyber_key.users`, mis. `admkeu`) harus **ada** di tabel user absensi. Jika username berbeda antara kedua sistem, tambahkan logika pencocokan di blok SSO atau buat akun mirror di absensi.

---

## 5. Format token

Token dikirim sebagai query string:

```
https://presensi-raudhatulquran.smartpayment.co.id/login.php?sso=1&token={BODY}.{SIGNATURE}
```

**Struktur token:**

```
token = base64url(json_payload) + "." + hmac_sha256(body, SSO_SHARED_SECRET)
```

**Contoh payload (setelah di-decode):**

```json
{
  "iss": "Portal Roudhatul Quran Mojokerto",
  "sub": "admkeu",
  "username": "admkeu",
  "name": "Admin Keuangan",
  "role": "admfak",
  "iat": 1781752937,
  "exp": 1781753237
}
```

**Verifikasi di absensi:**

1. Pisahkan `body` dan `signature` dengan `explode('.', $token)`.
2. Hitung `hash_hmac('sha256', $body, SSO_SHARED_SECRET)`.
3. Bandingkan dengan `hash_equals()` — jangan pakai `==`.
4. Decode body: `base64_decode(strtr($body, '-_', '+/'))` lalu `json_decode`.
5. Cek `exp` > waktu sekarang.

Fungsi lengkap ada di `absensi_sso_verify.php` → `verify_sso_token()`.

---

## 6. Penanganan error

Jika SSO gagal, absensi bisa redirect dengan parameter:

| Parameter | Arti |
|-----------|------|
| `?sso_error=1` | Token tidak valid atau kedaluwarsa |
| `?sso_error=db` | Gagal koneksi database |
| `?sso_error=notfound` | Username dari portal tidak ditemukan di DB absensi |

Contoh tampilkan pesan di `login.php`:

```php
if (isset($_GET['sso_error'])) {
    $pesan = match ($_GET['sso_error']) {
        '1' => 'Sesi SSO tidak valid atau sudah kedaluwarsa.',
        'db' => 'Kesalahan koneksi database.',
        'notfound' => 'Akun Anda belum terdaftar di sistem absensi.',
        default => 'Login SSO gagal.',
    };
    echo '<div class="alert">' . htmlspecialchars($pesan) . '</div>';
}
```

---

## 7. Pengujian

### Langkah uji end-to-end

1. Jalankan portal: `php artisan serve` atau akses via XAMPP.
2. Login dengan akun `cyber_key` yang punya password (mis. `admkeu` / `123`).
3. Klik kartu **Absensi** di dashboard.
4. Browser harus redirect ke URL absensi dengan `?sso=1&token=...`.
5. Jika SSO di absensi sudah dipasang → langsung masuk dashboard.
6. Jika belum dipasang → halaman login absensi tetap tampil (normal).

### Uji manual token (opsional)

Setelah login portal, buka di browser:

```
http://127.0.0.1:8000/sso/absensi
```

Perhatikan URL redirect di address bar — pastikan mengarah ke:

```
https://presensi-raudhatulquran.smartpayment.co.id/login.php?sso=1&token=...
```

---

## 8. Checklist deploy

- [ ] `SSO_SHARED_SECRET` sama di portal (`.env`) dan absensi (`sso.php` / `login.php`)
- [ ] `ABSENSI_SSO_URL` mengarah ke URL yang benar (`login.php` atau `sso.php`)
- [ ] `php artisan config:clear` dijalankan setelah ubah `.env` portal
- [ ] Kredensial DB absensi di CONFIG sudah benar
- [ ] Username portal ada di tabel user absensi
- [ ] Variabel `$_SESSION` SSO sama dengan login manual absensi
- [ ] `ABS_HOME_URL` mengarah ke halaman dashboard yang benar
- [ ] Token TTL (`SSO_TOKEN_TTL`) cukup untuk jaringan lambat (disarankan 300–600 detik)

---

## 9. Keamanan

- Ganti `SSO_SHARED_SECRET` default dengan string acak panjang (min. 32 karakter).
- Jangan commit `.env` ke repository publik.
- Token bersifat **sekali pakai dalam waktu singkat** — jangan simpan di log permanen.
- Gunakan HTTPS di production jika memungkinkan (saat ini server memakai HTTP).
- Hanya terima parameter `token` dari redirect portal, jangan terima token dari form POST publik tanpa verifikasi.

---

## 10. File terkait di proyek portal

| File | Fungsi |
|------|--------|
| `config/portal.php` | Menu absensi + URL default |
| `.env` | `ABSENSI_SSO_URL`, `SSO_SHARED_SECRET`, `SSO_TOKEN_TTL` |
| `app/Http/Controllers/PortalController.php` | Membuat token & redirect (`absensiSso`) |
| `routes/web.php` | Route `GET /sso/absensi` |
| `docs/sso/absensi_sso_verify.php` | Kode PHP siap salin ke server absensi |
| `docs/sso/PANDUAN_SSO.md` | Dokumen ini |

---

## Pertanyaan umum

**Q: Klik Absensi tapi tetap ke form login absensi?**  
A: SSO di sisi absensi belum dipasang, atau secret tidak cocok, atau username tidak ada di DB absensi.

**Q: Bisa pakai `sso.php` dan `login.php` sekaligus?**  
A: Ya. Portal cukup diarahkan ke salah satu URL. `sso.php` lebih bersih karena tidak mengubah `login.php` yang sudah jalan.

**Q: Akun `admin` di absensi default `admin` / `admin123` — apakah otomatis SSO?**  
A: SSO memakai username dari portal (`cyber_key`). Pastikan ada user `admin` (atau username yang sama) di tabel absensi, atau sesuaikan mapping di kode SSO.
