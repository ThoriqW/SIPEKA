<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\PenempatanPegawai;
use App\Models\Unor;
use Illuminate\Support\Collection;

class ProjectionService
{
    public function __construct(
        private BupCalculator $bupCalculator,
    ) {}

    /**
     * Dapatkan mapping label tahun untuk 5 tahun proyeksi.
     * Key 1..5 → tahun aktual berbasis tahun berjalan.
     *
     * Contoh (tahun berjalan 2026): [1 => '2026', 2 => '2027', ..., 5 => '2030']
     */
    public function getTahunLabels(): array
    {
        $t = (int) date('Y');
        $labels = [];
        for ($n = 1; $n <= 5; $n++) {
            $labels[$n] = (string) ($t + $n - 1);
        }
        return $labels;
    }

    /**
     * Hitung proyeksi pensiun per UNOR + jabatan untuk 5 tahun ke depan.
     * Returns [unor_id => [jabatan_id => ['counts' => [1=>count,...], 'pegawai' => [...]]]]
     *
     * @param int[]|null $unorIds Batasi ke UNOR tertentu. Pemanggil bertanggung jawab
     *                           menyertakan turunan UNOR yang dimaksud — pola ini sama
     *                           dengan pembatasan kebutuhan/bezetting di FlattenedTreeService.
     *                           null = seluruh UNOR.
     */
    public function hitungProyeksiPensiunPerJabatan(?array $unorIds = null): array
    {
        $t = (int) date('Y');
        $result = [];

        $query = Pegawai::query()
            ->with(['jabatan', 'penempatanAktif'])
            ->select(['id', 'nip', 'nama', 'gelar_depan', 'gelar_belakang', 'tanggal_lahir', 'jenis_kepegawaian', 'jabatan_id'])
            ->whereNotNull('jabatan_id');

        if ($unorIds !== null) {
            $query->whereHas('penempatanAktif', fn($q) => $q->whereIn('unor_id', $unorIds));
        }

        $pegawaiList = $query->get();

        foreach ($pegawaiList as $pegawai) {
            // Hanya proses pegawai yang memiliki penempatan aktif
            if (!$pegawai->penempatanAktif) {
                continue;
            }

            $unorId = $pegawai->penempatanAktif->unor_id;
            $jabatanId = $pegawai->jabatan_id;

            $tanggalPensiun = $this->bupCalculator->hitungTanggalPensiun(
                $pegawai->tanggal_lahir,
                $pegawai->jabatan?->jenjang ?? '',
                $pegawai->jenis_kepegawaian,
                $pegawai->jabatan->nama_jabatan ?? null
            );
            $tahunPensiun = (int) $tanggalPensiun->format('Y');

            // Hitung offset tahun (1..5) dari tahun berjalan
            $n = $tahunPensiun - $t + 1;

            // Hanya catat jika dalam rentang proyeksi 5 tahun
            if ($n >= 1 && $n <= 5) {
                $result[$unorId][$jabatanId]['counts'][$n] = ($result[$unorId][$jabatanId]['counts'][$n] ?? 0) + 1;
                $result[$unorId][$jabatanId]['pegawai'][] = [
                    'nip'             => $pegawai->nip,
                    'nama'            => $pegawai->namaLengkap(),
                    'tahun_pensiun'   => $tahunPensiun,
                ];
            }
        }

        // Pastikan semua entri memiliki array counts lengkap 1..5
        foreach ($result as $unorId => $jabatans) {
            foreach ($jabatans as $jabatanId => $data) {
                for ($n = 1; $n <= 5; $n++) {
                    $result[$unorId][$jabatanId]['counts'][$n] = $result[$unorId][$jabatanId]['counts'][$n] ?? 0;
                }
                ksort($result[$unorId][$jabatanId]['counts']);
            }
        }

        return $result;
    }

    /**
     * Daftar pegawai dengan penempatan aktif yang tanggal pensiunnya sudah
     * mencapai atau melewati hari ini.
     *
     * Tanggal pensiun memakai BupCalculator — aturan yang sama dengan
     * proyeksi — sehingga laporan ini konsisten dengan kolom proyeksi.
     * Penempatan aktif ganda untuk pegawai yang sama dihitung sekali agar
     * laporan tidak menduplikasi orang.
     *
     * @return Collection<int, array{
     *     pegawai: Pegawai,
     *     nip: string,
     *     nama: string,
     *     jabatan: string,
     *     jenjang: string|null,
     *     unor: string,
     *     unor_jalur: string,
     *     tanggal_pensiun: \DateTimeImmutable,
     *     hari_terlewat: int,
     * }>
     */
    public function pegawaiMelewatiBup(): Collection
    {
        $hariIni = new \DateTimeImmutable(now()->toDateString());
        $allUnor = Unor::orderBy('nama_unor')->get()->keyBy('id');

        $penempatan = PenempatanPegawai::with(['pegawai.jabatan.masterJabatan', 'unor'])
            ->where('is_active', true)
            ->get();

        $hasil = [];

        foreach ($penempatan as $p) {
            $pegawai = $p->pegawai;

            if (!$pegawai || !$pegawai->jabatan || !$pegawai->tanggal_lahir) {
                continue;
            }

            // Satu pegawai cukup muncul sekali.
            if (isset($hasil[$pegawai->id])) {
                continue;
            }

            $tanggalPensiun = $this->bupCalculator->hitungTanggalPensiun(
                $pegawai->tanggal_lahir,
                $pegawai->jabatan->jenjang ?? '',
                $pegawai->jenis_kepegawaian ?? '',
                $pegawai->jabatan->nama_jabatan,
            );

            if ($tanggalPensiun > $hariIni) {
                continue;
            }

            $hasil[$pegawai->id] = [
                'pegawai' => $pegawai,
                'nip' => $pegawai->nip,
                'nama' => $pegawai->namaLengkap(),
                'jabatan' => $pegawai->jabatan->namaTampil(),
                'jenjang' => $pegawai->jabatan->jenjang,
                'unor' => $p->unor?->nama_unor ?? '-',
                'unor_jalur' => $p->unor ? $p->unor->pathLabel($allUnor) : '-',
                'tanggal_pensiun' => $tanggalPensiun,
                'hari_terlewat' => (int) $tanggalPensiun->diff($hariIni)->days,
            ];
        }

        return collect($hasil)
            ->sortBy(fn(array $row) => $row['tanggal_pensiun']->format('Y-m-d') . '|' . $row['nama'])
            ->values();
    }
}
