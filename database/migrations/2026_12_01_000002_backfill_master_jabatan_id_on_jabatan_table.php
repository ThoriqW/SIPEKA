<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Isi master_jabatan_id pada baris jabatan lama berdasarkan nama jabatan.
     *
     * Nama jabatan pada tabel jabatan mengikuti format "Parent" atau
     * "Parent - Sub". Data saat ini seluruhnya dapat dipetakan; baris yang
     * tidak ditemukan dibiarkan NULL dan dicatat ke log agar tidak
     * menggagalkan deployment.
     */
    public function up(): void
    {
        DB::table('jabatan')->chunkById(500, function ($jabatanRows) {
            foreach ($jabatanRows as $jabatan) {
                $masterJabatanId = $this->resolveMasterJabatanId(
                    (string) $jabatan->nama_jabatan,
                    (string) $jabatan->jenis_jabatan
                );

                if ($masterJabatanId === null) {
                    Log::warning('Backfill master_jabatan_id: referensi tidak ditemukan', [
                        'jabatan_id' => $jabatan->id,
                        'nama_jabatan' => $jabatan->nama_jabatan,
                        'jenis_jabatan' => $jabatan->jenis_jabatan,
                    ]);

                    continue;
                }

                DB::table('jabatan')
                    ->where('id', $jabatan->id)
                    ->update(['master_jabatan_id' => $masterJabatanId]);
            }
        });

        $unmapped = DB::table('jabatan')->whereNull('master_jabatan_id')->count();

        if ($unmapped > 0) {
            Log::warning("Backfill master_jabatan_id: {$unmapped} baris jabatan belum terpetakan.");
        }
    }

    public function down(): void
    {
        DB::table('jabatan')->update(['master_jabatan_id' => null]);
    }

    private function resolveMasterJabatanId(string $namaJabatan, string $jenisJabatan): ?int
    {
        $parts = explode(' - ', $namaJabatan);
        $namaParent = $parts[0];
        $namaSub = $parts[1] ?? null;

        $parent = DB::table('master_jabatan')
            ->where('nama_jabatan', $namaParent)
            ->where('jenis_jabatan', $jenisJabatan)
            ->whereNull('parent_id')
            ->first();

        if ($parent === null) {
            return null;
        }

        if ($namaSub !== null) {
            $childId = DB::table('master_jabatan')
                ->where('parent_id', $parent->id)
                ->where('sub_jabatan', $namaSub)
                ->value('id');

            if ($childId !== null) {
                return (int) $childId;
            }
        }

        return (int) $parent->id;
    }
};
