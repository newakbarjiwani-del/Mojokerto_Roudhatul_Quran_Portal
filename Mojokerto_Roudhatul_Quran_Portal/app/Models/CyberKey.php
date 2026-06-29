<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Akun login portal yang bersumber dari tabel `cyber_key`
 * pada database Mahad Tahfidz (koneksi "mahad").
 *
 * Struktur kolom: users, kunci, password (MD5), fid, ket (nama), kel (role), urut.
 */
class CyberKey extends Authenticatable
{
    protected $connection = 'mahad';

    protected $table = 'cyber_key';

    protected $primaryKey = 'users';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /**
     * Tabel ini tidak memiliki kolom remember_token,
     * jadi fitur "ingat saya" dinonaktifkan agar tidak error.
     */
    protected $rememberTokenName = '';

    protected $hidden = [
        'password',
    ];

    /**
     * Nama tampilan pengguna diambil dari kolom keterangan (ket).
     */
    public function getNameAttribute(): ?string
    {
        return $this->attributes['ket'] ?? $this->attributes['users'] ?? null;
    }

    /**
     * Role / kelompok pengguna diambil dari kolom kel.
     */
    public function getRoleAttribute(): ?string
    {
        return $this->attributes['kel'] ?? null;
    }
}
