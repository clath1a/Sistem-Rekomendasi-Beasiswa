<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Beasiswa extends Model
{
    use HasFactory;

    protected $table = 'beasiswa';
    protected $primaryKey = 'idbeasiswa';

    protected $fillable = [
        'nama_beasiswa',
        'penyelenggara_beasiswa',
        'kategori',
        'deskripsi_beasiswa',
        'kriteria_persyaratan',
        'text_kriteria_combined',
        'deadline_pendaftaran',
        'link_pendaftaran',
        'poster_url',
        'status_aktif',
    ];

    public function rekomendasi()
    {
        return $this->hasMany(Rekomendasi::class, 'beasiswa_id', 'idbeasiswa');
    }
}
