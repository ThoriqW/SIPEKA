<?php

namespace Tests\Unit;

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\PenempatanPegawai;
use App\Models\Unor;
use App\Services\ProjectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PensiunTerlewatTest extends TestCase
{
    use RefreshDatabase;

    private Unor $unit;
    private Jabatan $jabatan;

    protected function setUp(): void
    {
        parent::setUp();

        $root = Unor::create([
            'nama_unor' => 'Pemerintah Kota Palu',
            'kode_unor' => 'PEMKOT',
            'parent_id' => null,
        ]);
        $opd = Unor::create([
            'nama_unor' => 'Dinas Uji',
            'kode_unor' => 'UJI',
            'parent_id' => $root->id,
        ]);
        $this->unit = Unor::create([
            'nama_unor' => 'Bidang Uji',
            'kode_unor' => 'UJI-B',
            'parent_id' => $opd->id,
        ]);

        $this->jabatan = Jabatan::create([
            'nama_jabatan' => 'Pegawai Uji',
            'kode_jabatan' => 'UJI-001',
            'jenis_jabatan' => 'Pelaksana',
            'kelas_jabatan' => 6,
            'jenjang' => 'Pelaksana',
        ]);
    }

    #[Test]
    public function pegawai_dengan_bup_hari_ini_masuk_laporan()
    {
        $this->buatPegawai('Hari Ini', now()->subYears(58)->toDateString());

        $daftar = app(ProjectionService::class)->pegawaiMelewatiBup();

        $this->assertCount(1, $daftar);
        $this->assertSame('Hari Ini', $daftar->first()['nama']);
        $this->assertSame(0, $daftar->first()['hari_terlewat']);
    }

    #[Test]
    public function pegawai_dengan_bup_kemarin_masuk_dan_terhitung_terlewat()
    {
        $this->buatPegawai('Kemarin', now()->subYears(58)->subDay()->toDateString());

        $daftar = app(ProjectionService::class)->pegawaiMelewatiBup();

        $this->assertCount(1, $daftar);
        $this->assertSame(1, $daftar->first()['hari_terlewat']);
    }

    #[Test]
    public function pegawai_dengan_bup_besok_tidak_masuk_laporan()
    {
        $this->buatPegawai('Besok', now()->subYears(58)->addDay()->toDateString());

        $this->assertCount(0, app(ProjectionService::class)->pegawaiMelewatiBup());
    }

    #[Test]
    public function pegawai_tanpa_penempatan_aktif_tidak_masuk_laporan()
    {
        $this->buatPegawai('Nonaktif', now()->subYears(59)->toDateString(), aktif: false);

        $this->assertCount(0, app(ProjectionService::class)->pegawaiMelewatiBup());
    }

    #[Test]
    public function pegawai_tanpa_jabatan_tidak_masuk_laporan()
    {
        $pegawai = Pegawai::create([
            'nama' => 'Tanpa Jabatan',
            'nip' => $this->nipBerikutnya(),
            'jenis_kepegawaian' => 'PNS',
            'tanggal_lahir' => now()->subYears(59)->toDateString(),
            'golongan_pangkat' => 'III/a',
            'pendidikan' => 'D4/S1',
            'jabatan_id' => null,
        ]);

        PenempatanPegawai::create([
            'pegawai_id' => $pegawai->id,
            'unor_id' => $this->unit->id,
            'jabatan_id' => $this->jabatan->id,
            'tanggal_mulai' => '2020-01-01',
            'is_active' => true,
        ]);

        $this->assertCount(0, app(ProjectionService::class)->pegawaiMelewatiBup());
    }

    #[Test]
    public function penempatan_aktif_ganda_dihitung_sekali()
    {
        $pegawai = $this->buatPegawai('Ganda', now()->subYears(59)->toDateString());

        PenempatanPegawai::create([
            'pegawai_id' => $pegawai->id,
            'unor_id' => $this->unit->id,
            'jabatan_id' => $this->jabatan->id,
            'tanggal_mulai' => '2021-01-01',
            'is_active' => true,
        ]);

        $this->assertCount(1, app(ProjectionService::class)->pegawaiMelewatiBup());
    }

    #[Test]
    public function nama_menyertakan_gelar_depan_dan_belakang()
    {
        $this->buatPegawai(
            'Bernama',
            now()->subYears(59)->toDateString(),
            gelarDepan: 'Drs.',
            gelarBelakang: 'M.Si.',
        );

        $daftar = app(ProjectionService::class)->pegawaiMelewatiBup();

        $this->assertSame('Drs. Bernama, M.Si.', $daftar->first()['nama']);
    }

    #[Test]
    public function diurutkan_dari_tanggal_pensiun_paling_lama()
    {
        $this->buatPegawai('Baru', now()->subYears(58)->subDays(2)->toDateString());
        $this->buatPegawai('Lama', now()->subYears(59)->toDateString());

        $nama = app(ProjectionService::class)->pegawaiMelewatiBup()->pluck('nama')->all();

        $this->assertSame(['Lama', 'Baru'], $nama);
    }

    #[Test]
    public function unit_organisasi_memakai_jalur_relatif_tanpa_root()
    {
        $this->buatPegawai('Jalur', now()->subYears(59)->toDateString());

        $daftar = app(ProjectionService::class)->pegawaiMelewatiBup();

        $this->assertSame('Dinas Uji » Bidang Uji', $daftar->first()['unor_jalur']);
        $this->assertSame('Bidang Uji', $daftar->first()['unor']);
    }

    private function buatPegawai(
        string $nama,
        string $tanggalLahir,
        ?string $gelarDepan = null,
        ?string $gelarBelakang = null,
        bool $aktif = true,
    ): Pegawai {
        $pegawai = Pegawai::create([
            'nama' => $nama,
            'gelar_depan' => $gelarDepan,
            'gelar_belakang' => $gelarBelakang,
            'nip' => $this->nipBerikutnya(),
            'jenis_kepegawaian' => 'PNS',
            'tanggal_lahir' => $tanggalLahir,
            'golongan_pangkat' => 'III/a',
            'pendidikan' => 'D4/S1',
            'jabatan_id' => $this->jabatan->id,
        ]);

        PenempatanPegawai::create([
            'pegawai_id' => $pegawai->id,
            'unor_id' => $this->unit->id,
            'jabatan_id' => $this->jabatan->id,
            'tanggal_mulai' => '2020-01-01',
            'is_active' => $aktif,
        ]);

        return $pegawai;
    }

    private function nipBerikutnya(): string
    {
        static $n = 0;
        $n++;

        return '20000101202501' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
