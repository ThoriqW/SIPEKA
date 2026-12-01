<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferensiJabatan extends Model
{
    protected $table = 'master_jabatan';

    /**
     * Kelompok fungsional yang dipakai dashboard.
     */
    public const KELOMPOK_OPTIONS = [
        'Tenaga Guru',
        'Tenaga Kesehatan',
        'Tenaga Teknis',
    ];

    protected $fillable = [
        'nama_jabatan',
        'jenis_jabatan',
        'jenjang',
        'sub_jabatan',
        'kelompok',
        'parent_id',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Entri SOTK yang menggunakan referensi jabatan ini.
     */
    public function jabatan(): HasMany
    {
        return $this->hasMany(Jabatan::class, 'master_jabatan_id');
    }

    /**
     * Scope filter by jenis_jabatan.
     */
    public function scopeByJenis($query, string $jenis)
    {
        return $query->where('jenis_jabatan', $jenis)
            ->orderBy('parent_id')
            ->orderBy('nama_jabatan');
    }
}
