<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\ReferensiJabatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardTenagaKesehatanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private int $pegawaiSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Admin Uji',
            'nip' => 'admin-uji',
            'email' => null,
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function buatMaster(
        string $nama,
        string $jenis = 'Fungsional',
        ?string $kelompok = null,
        ?int $parentId = null,
        ?string $subJabatan = null,
    ): ReferensiJabatan {
        return ReferensiJabatan::create([
            'nama_jabatan' => $nama,
            'jenis_jabatan' => $jenis,
            'jenjang' => null,
            'sub_jabatan' => $subJabatan,
            'kelompok' => $kelompok,
            'parent_id' => $parentId,
        ]);
    }

    private function buatJabatan(string $nama, string $jenis, ?int $masterId): Jabatan
    {
        return Jabatan::create([
            'nama_jabatan' => $nama,
            'kode_jabatan' => uniqid('UJI-'),
            'jenis_jabatan' => $jenis,
            'kelas_jabatan' => 8,
            'jenjang' => $jenis === 'Pelaksana' ? 'Pelaksana' : 'Ahli Pertama',
            'master_jabatan_id' => $masterId,
        ]);
    }

    private function buatPegawai(Jabatan $jabatan, string $jenisKepegawaian = 'PNS'): Pegawai
    {
        $this->pegawaiSeq++;

        return Pegawai::create([
            'nama' => 'Pegawai Uji ' . $this->pegawaiSeq,
            'nip' => '999' . str_pad((string) $this->pegawaiSeq, 15, '0', STR_PAD_LEFT),
            'jenis_kepegawaian' => $jenisKepegawaian,
            'tanggal_lahir' => '1990-01-01',
            'golongan_pangkat' => 'III/a',
            'pendidikan' => 'D4/S1',
            'kualifikasi_pendidikan' => null,
            'jabatan_id' => $jabatan->id,
        ]);
    }

    private function dashboardCounts(): array
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));
        $response->assertOk();

        return $response->viewData('counts');
    }

    #[Test]
    public function dashboard_menghitung_tenaga_kesehatan_dari_relasi_master()
    {
        $master = $this->buatMaster('Bidan', 'Fungsional', 'Tenaga Kesehatan');
        $jabatan = $this->buatJabatan('Bidan', 'Fungsional', $master->id);
        $this->buatPegawai($jabatan);

        $counts = $this->dashboardCounts();

        $this->assertSame(1, $counts['Tenaga Kesehatan']);
        $this->assertSame(0, $counts['Tenaga Guru']);
        $this->assertSame(0, $counts['Non Guru & Non Kesehatan']);
    }

    #[Test]
    public function dashboard_menghitung_sub_jabatan_tenaga_kesehatan()
    {
        $root = $this->buatMaster('Dokter', 'Fungsional', 'Tenaga Kesehatan');
        $child = $this->buatMaster('Dokter', 'Fungsional', 'Tenaga Kesehatan', $root->id, 'Dokter Spesialis Anak');

        $jabatan = $this->buatJabatan('Dokter - Dokter Spesialis Anak', 'Fungsional', $child->id);
        $this->buatPegawai($jabatan, 'PPPK');

        $counts = $this->dashboardCounts();

        $this->assertSame(1, $counts['Tenaga Kesehatan']);
    }

    #[Test]
    public function dashboard_memisahkan_guru_teknis_dan_tanpa_kelompok()
    {
        $guru = $this->buatMaster('Guru', 'Fungsional', 'Tenaga Guru');
        $teknis = $this->buatMaster('Pranata Komputer', 'Fungsional', 'Tenaga Teknis');
        $tanpaKelompok = $this->buatMaster('Penata Ruang', 'Fungsional', null);

        $this->buatPegawai($this->buatJabatan('Guru', 'Fungsional', $guru->id));
        $this->buatPegawai($this->buatJabatan('Pranata Komputer', 'Fungsional', $teknis->id));
        $this->buatPegawai($this->buatJabatan('Penata Ruang', 'Fungsional', $tanpaKelompok->id));
        $this->buatPegawai($this->buatJabatan('Jabatan Lama', 'Fungsional', null));

        $counts = $this->dashboardCounts();

        $this->assertSame(1, $counts['Tenaga Guru']);
        $this->assertSame(0, $counts['Tenaga Kesehatan']);
        $this->assertSame(3, $counts['Non Guru & Non Kesehatan']);
    }

    #[Test]
    public function dashboard_memakai_relasi_master_bukan_nama_jabatan()
    {
        // Nama jabatan SOTK tidak lagi menentukan kategori.
        $nakes = $this->buatMaster('Bidan', 'Fungsional', 'Tenaga Kesehatan');
        $this->buatPegawai($this->buatJabatan('Nama Lama Tidak Cocok', 'Fungsional', $nakes->id));

        // Nama "Bidan" pada SOTK tidak membuatnya Tenaga Kesehatan bila
        // relasi master-nya bukan kelompok tersebut.
        $lain = $this->buatMaster('Penata Ruang', 'Fungsional', null);
        $this->buatPegawai($this->buatJabatan('Bidan', 'Fungsional', $lain->id));

        $counts = $this->dashboardCounts();

        $this->assertSame(1, $counts['Tenaga Kesehatan']);
        $this->assertSame(1, $counts['Non Guru & Non Kesehatan']);
    }

    #[Test]
    public function dashboard_tidak_menghitung_jabatan_non_fungsional()
    {
        $master = $this->buatMaster('Bidan', 'Fungsional', 'Tenaga Kesehatan');
        $jabatan = $this->buatJabatan('Bidan', 'Pelaksana', $master->id);
        $this->buatPegawai($jabatan);

        $counts = $this->dashboardCounts();

        $this->assertSame(0, $counts['Tenaga Kesehatan']);
        $this->assertSame(0, $counts['Tenaga Guru']);
        $this->assertSame(0, $counts['Non Guru & Non Kesehatan']);
    }

    #[Test]
    public function seeder_menautkan_seluruh_jabatan_ke_master_jabatan()
    {
        $this->seed();

        $this->assertSame(0, Jabatan::whereNull('master_jabatan_id')->count());
    }
}
