<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Jabatan extends Model
{
    protected $table = 'jabatan';

    protected $fillable = [
        'nama_jabatan',
        'kode_jabatan',
        'jenis_jabatan',
        'kelas_jabatan',
        'jenjang',
        'master_jabatan_id',
    ];

    protected function casts(): array
    {
        return [
            'kelas_jabatan' => 'integer',
        ];
    }

    /**
     * Dapatkan UNOR utama jabatan ini melalui tabel SOTK.
     * Mengembalikan UNOR pertama (non-root) dari SOTK entries.
     */
    public function unor(): ?Unor
    {
        return $this->sotkEntries->first()?->unor;
    }

    public function pegawai(): HasMany
    {
        return $this->hasMany(Pegawai::class);
    }

    /**
     * Referensi jabatan asal entri SOTK ini.
     */
    public function masterJabatan(): BelongsTo
    {
        return $this->belongsTo(ReferensiJabatan::class, 'master_jabatan_id');
    }

    /**
     * Label jabatan untuk ditampilkan di layar dan export.
     *
     * Nama mentah pada kolom `nama_jabatan` tetap dipakai untuk BUP, validasi
     * SOTK, dan penyimpanan. Untuk tampilan, sub jabatan lebih jelas memakai
     * `sub_jabatan` dari master; data legacy tanpa relasi master diurai dari
     * format "Parent - Sub".
     */
    public function namaTampil(): string
    {
        $master = $this->masterJabatan;

        if ($master) {
            if ($master->parent_id !== null) {
                $induk = trim((string) $master->nama_jabatan);
                $sub = trim((string) $master->sub_jabatan);

                if ($sub !== '') {
                    return $this->gabungLabelJabatan($induk, $sub);
                }
            } else {
                $root = trim((string) $master->nama_jabatan);

                if ($root !== '') {
                    return $root;
                }
            }
        }

        return $this->labelDariNamaMentah();
    }

    /**
     * Fallback untuk baris yang belum tertaut ke master jabatan.
     */
    private function labelDariNamaMentah(): string
    {
        $nama = trim((string) $this->nama_jabatan);

        if ($nama === '') {
            return '-';
        }

        if (str_contains($nama, ' - ')) {
            $sub = trim(Str::after($nama, ' - '));

            if ($sub !== '') {
                return $this->gabungLabelJabatan(trim(Str::before($nama, ' - ')), $sub);
            }
        }

        return $nama;
    }

    /**
     * Gabungkan nama induk dan sub tanpa mengulang induk yang sudah ada di
     * dalam nama sub (mis. "Dokter" + "Dokter Spesialis Anak").
     */
    private function gabungLabelJabatan(string $induk, string $sub): string
    {
        $induk = trim($induk);
        $sub = trim($sub);

        if ($induk === '') {
            return $sub;
        }

        if ($sub === '') {
            return $induk;
        }

        $indukLower = mb_strtolower($induk);
        $subLower = mb_strtolower($sub);

        if ($subLower === $indukLower || str_starts_with($subLower, $indukLower . ' ')) {
            return $sub;
        }

        return $induk . ' ' . $sub;
    }

    /**
     * SOTK entries yang menempatkan jabatan ini di berbagai UNOR.
     */
    public function sotkEntries(): HasMany
    {
        return $this->hasMany(Sotk::class);
    }

    /**
     * Kebutuhan pegawai untuk jabatan ini.
     */
    public function kebutuhanPegawai(): HasMany
    {
        return $this->hasMany(KebutuhanPegawai::class);
    }
}
