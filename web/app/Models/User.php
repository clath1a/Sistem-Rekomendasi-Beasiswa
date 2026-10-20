<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $primaryKey = 'idusers';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'role',
        'nama_lengkap',
        'email',
        'password',
        'tanggal_lahir',
        'pendidikan_terakhir',
        'asal_pendidikan',
        'kota_asal',
        'kota_tujuan_studi',
        'kampus_tujuan',
        'ada_keluarga_di_tujuan',
        'kekurangan_ekonomi',
        'penyebab_ekonomi',
        'prestasi_diraih',
        'pengalaman_organisasi',
        'peminatan',
        'text_profile_combined',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * Cek apakah user adalah administrator
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Cek apakah user adalah siswa
     */
    public function isSiswa(): bool
    {
        return $this->role === 'siswa';
    }

    /**
     * Accessor agar $user->nama tetap dapat dibaca jika dipanggil
     */
    public function getNamaAttribute(): string
    {
        return $this->nama_lengkap ?? '';
    }

    /**
     * Relasi ke hasil rekomendasi
     */
    public function rekomendasi()
    {
        return $this->hasMany(Rekomendasi::class, 'users_id', 'idusers');
    }
}
