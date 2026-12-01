<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\PenempatanPegawai;
use App\Models\Unor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LaporanPensiunTest extends TestCase
{
    use RefreshDatabase;

    private Unor $unit;
    private Jabatan $jabatan;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);

        $root = Unor::create([
            'nama_unor' => 'Pemerintah Kota Palu',
            'kode_unor' => 'PEMKOT',
            'parent_id' => null,
        ]);
        $opd = Unor::create([
            'nama_unor' => 'Dinas Laporan',
            'kode_unor' => 'LAP',
            'parent_id' => $root->id,
        ]);
        $this->unit = Unor::create([
            'nama_unor' => 'Bidang Laporan',
            'kode_unor' => 'LAP-B',
            'parent_id' => $opd->id,
        ]);

        $this->jabatan = Jabatan::create([
            'nama_jabatan' => 'Pegawai Laporan',
            'kode_jabatan' => 'LAP-001',
            'jenis_jabatan' => 'Pelaksana',
            'kelas_jabatan' => 6,
            'jenjang' => 'Pelaksana',
        ]);
    }

    #[Test]
    public function tamu_diarahkan_ke_halaman_login()
    {
        $this->get(route('admin.laporan.pensiun-terlewat'))->assertRedirect('/login');
    }

    #[Test]
    public function user_biasa_juga_dapat_membuka_laporan()
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('admin.laporan.pensiun-terlewat'))
            ->assertOk()
            ->assertSee('Pegawai Melewati BUP');
    }

    #[Test]
    public function laporan_menampilkan_pegawai_yang_sudah_melewati_bup()
    {
        $this->buatPegawai('Sudah Pensiun', now()->subYears(59)->toDateString());
        $this->buatPegawai('Belum Pensiun', now()->subYears(40)->toDateString());

        $response = $this->actingAs($this->admin)->get(route('admin.laporan.pensiun-terlewat'));

        $response->assertOk();
        $response->assertSee('Pegawai Melewati BUP');
        $response->assertSee('Sudah Pensiun');
        $response->assertDontSee('Belum Pensiun');
    }

    #[Test]
    public function pegawai_yang_pensiun_hari_ini_ikut_tampil()
    {
        $this->buatPegawai('Pensiun Hari Ini', now()->subYears(58)->toDateString());

        $response = $this->actingAs($this->admin)->get(route('admin.laporan.pensiun-terlewat'));

        $response->assertOk();
        $response->assertSee('Pensiun Hari Ini');
        $response->assertSee('Hari ini');
    }

    #[Test]
    public function laporan_menampilkan_keadaan_kosong()
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.pensiun-terlewat'));

        $response->assertOk();
        $response->assertSee('Tidak ada pegawai yang melewati BUP.');
    }

    #[Test]
    public function menu_pegawai_memiliki_tautan_ke_laporan()
    {
        $response = $this->actingAs($this->admin)->get(route('admin.pegawai.index'));

        $response->assertOk();
        $response->assertSee('Pegawai Melewati BUP');
        $response->assertSee(route('admin.laporan.pensiun-terlewat'), escape: false);
    }

    #[Test]
    public function laporan_memakai_pagination_saat_lebih_dari_25_pegawai()
    {
        for ($i = 0; $i < 26; $i++) {
            $this->buatPegawai('Pensiunan ' . $i, now()->subYears(59)->toDateString());
        }

        $response = $this->actingAs($this->admin)->get(route('admin.laporan.pensiun-terlewat'));

        $response->assertOk();
        $response->assertSee('page=2', escape: false);
        $response->assertSee('Pensiunan');

        $this->actingAs($this->admin)
            ->get(route('admin.laporan.pensiun-terlewat', ['page' => 2]))
            ->assertOk()
            ->assertSee('Pensiunan');
    }

    private function buatPegawai(string $nama, string $tanggalLahir): Pegawai
    {
        $pegawai = Pegawai::create([
            'nama' => $nama,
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
            'is_active' => true,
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
