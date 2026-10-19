<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rekomendasi extends Model
{
    use HasFactory;

    protected $table = 'rekomendasi';
    protected $primaryKey = 'idrekomendasi';
    public $timestamps = false; // We only have created_at, but we'll manage it manually or let DB useCurrent() handle it, or enable it if we want Laravel to manage created_at only. Let's just disable timestamps completely to avoid 'updated_at' error since the column doesn't exist.

    protected $fillable = [
        'beasiswa_id',
        'users_id',
        'similarity_score',
        'ranking',
        'match_reasons',
    ];

    protected $casts = [
        'match_reasons' => 'array',
    ];

    public function beasiswa()
    {
        return $this->belongsTo(Beasiswa::class, 'beasiswa_id', 'idbeasiswa');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'users_id', 'idusers');
    }
}
