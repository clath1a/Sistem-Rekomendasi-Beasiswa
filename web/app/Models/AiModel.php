<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiModel extends Model
{
    use HasFactory;

    protected $table = 'ai_models';

    protected $fillable = [
        'name',
        'folder_name',
        'description',
        'version',
        'hidden_size',
        'size_mb',
        'is_active',
        'is_valid',
        'last_used_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_valid' => 'boolean',
        'last_used_at' => 'datetime',
        'size_mb' => 'float',
        'hidden_size' => 'integer',
    ];

    /**
     * Scope untuk mendapatkan model yang saat ini aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Ambil record model aktif
     */
    public static function getActive()
    {
        return self::where('is_active', true)->first();
    }
}
