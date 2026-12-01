<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\PenempatanPegawai;
use App\Models\ReferensiJabatan;
use App\Models\Sotk;
use App\Models\Unor;
use App\Models\User;
use App\Services\FlattenedTreeService;
use App\Services\ProjectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class JabatanNamaTampilTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Admin Uji',
            'nip' => 'admin-uji-tampil',
            'email' => null,
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function buatMaster(array $data = []): ReferensiJabatan
    {
        return ReferensiJabatan::create(array_merge([
            'nama_jabatan' => 'Dokter',
            'jenis_jabatan' => 'Fungsional',
            'jenjang' => null,
            'sub_jabatan' => null,
            'kelompok' => null,
            'parent_id' => null,
        ], $data));
    }

    private function buatJabatan(string $nama, ?int $masterId, string $jenis = 'Fungsional'): Jabatan
    {
        $this->seq++;

        return Jabatan::create([
            'nama_jabatan' => $nama,
            'kode_jabatan' => 'UJI-TAMPIL-' . $this->seq,
            'jenis_jabatan' => $jenis,
            'kelas_jabatan' => 8,
            'jenjang' => 'Ahli Pertama',
            'master_jabatan_id' => $masterId,
        ]);
    }

    private function buatUnor(): Unor
    {
        $this->seq++;

        return Unor::create([
            'nama_unor' => 'Unit Uji ' . $this->seq,
            'kode_unor' => 'UJI-TAMPIL-' . $this->seq,
            'parent_id' => null,
        ]);
    }

    private function buatPegawai(Jabatan $jabatan, string $tanggalLahir = '1990-01-01'): Pegawai
    {
        $this->seq++;

        return Pegawai::create([
            'nama' => 'Pegawai Uji ' . $this->seq,
            'nip' => '988' . str_pad((string) $this->seq, 15, '0', STR_PAD_LEFT),
            'jenis_kepegawaian' => 'PNS',
            'tanggal_lahir' => $tanggalLahir,
            'golongan_pangkat' => 'III/a',
            'pendidikan' => 'D4/S1',
            'kualifikasi_pendidikan' => null,
            'jabatan_id' => $jabatan->id,
        ]);
    }

    private function subDokter(): array
    {
        $root = $this->buatMaster(['nama_jabatan' => 'Dokter']);
        $child = $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $root->id,
            'sub_jabatan' => 'Dokter Pendidik Klinis',
        ]);

        return [$root, $child];
    }

    // ─────────────────── Helper label ───────────────────

    #[Test]
    public function label_root_memakai_nama_master()
    {
        $master = $this->buatMaster(['nama_jabatan' => 'Pranata Komputer']);
        $jabatan = $this->buatJabatan('Nama Mentah Lama', $master->id);

        $this->assertSame('Pranata Komputer', $jabatan->namaTampil());
        $this->assertSame('Nama Mentah Lama', $jabatan->nama_jabatan);
    }

    #[Test]
    public function label_child_tidak_mengulang_induk()
    {
        [$root, $child] = $this->subDokter();
        $jabatan = $this->buatJabatan('Dokter - Dokter Pendidik Klinis', $child->id);

        $this->assertSame('Dokter Pendidik Klinis', $jabatan->namaTampil());
    }

    #[Test]
    public function label_child_menambahkan_induk_bila_belum_ada()
    {
        $root = $this->buatMaster(['nama_jabatan' => 'Dokter']);
        $child = $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $root->id,
            'sub_jabatan' => 'Spesialis Anak',
        ]);
        $jabatan = $this->buatJabatan('Dokter - Spesialis Anak', $child->id);

        $this->assertSame('Dokter Spesialis Anak', $jabatan->namaTampil());
    }

    #[Test]
    public function label_legacy_mengurai_parent_dan_sub()
    {
        $this->assertSame(
            'Guru Matematika',
            $this->buatJabatan('Guru - Matematika', null)->namaTampil()
        );

        $this->assertSame(
            'Guru Matematika',
            $this->buatJabatan('Guru - Guru Matematika', null)->namaTampil()
        );

        $this->assertSame(
            'Pranata Komputer',
            $this->buatJabatan('Pranata Komputer', null)->namaTampil()
        );
    }

    #[Test]
    public function label_legacy_mempertahankan_sub_yang_mengandung_pemisah()
    {
        $jabatan = $this->buatJabatan('Dokter - Spesialis Anak - Konsultan', null);

        $this->assertSame('Dokter Spesialis Anak - Konsultan', $jabatan->namaTampil());
    }

    #[Test]
    public function label_child_dengan_sub_kosong_memakai_fallback_nama_mentah()
    {
        $root = $this->buatMaster(['nama_jabatan' => 'Dokter']);
        $child = $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $root->id,
            'sub_jabatan' => null,
        ]);
        $jabatan = $this->buatJabatan('Dokter - Spesialis Anak', $child->id);

        $this->assertSame('Dokter Spesialis Anak', $jabatan->namaTampil());
    }

    #[Test]
    public function label_kosong_menjadi_tanda_strip()
    {
        $jabatan = $this->buatJabatan('', null);

        $this->assertSame('-', $jabatan->namaTampil());
    }

    // ─────────────────── Permukaan tampilan ───────────────────

    #[Test]
    public function daftar_jabatan_menampilkan_label_bersih()
    {
        [, $child] = $this->subDokter();
        $this->buatJabatan('Dokter - Dokter Pendidik Klinis', $child->id);

        $response = $this->actingAs($this->user)->get(route('admin.jabatan.index'));

        $response->assertOk();
        $response->assertSee('Dokter Pendidik Klinis');
        $response->assertDontSee('Dokter - Dokter Pendidik Klinis');
    }

    #[Test]
    public function daftar_pegawai_menampilkan_label_bersih()
    {
        [, $child] = $this->subDokter();
        $jabatan = $this->buatJabatan('Dokter - Dokter Pendidik Klinis', $child->id);
        $this->buatPegawai($jabatan);

        $response = $this->actingAs($this->user)->get(route('admin.pegawai.index'));

        $response->assertOk();
        $response->assertSee('Dokter Pendidik Klinis');
        $response->assertDontSee('Dokter - Dokter Pendidik Klinis');
    }

    #[Test]
    public function dropdown_jabatan_per_unor_mengembalikan_label_bersih()
    {
        [, $child] = $this->subDokter();
        $jabatan = $this->buatJabatan('Dokter - Dokter Pendidik Klinis', $child->id);
        $unor = $this->buatUnor();
        Sotk::create(['unor_id' => $unor->id, 'jabatan_id' => $jabatan->id]);

        $response = $this->actingAs($this->user)
            ->get(route('admin.jabatan.by-opd', ['unor_id' => $unor->id]));

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $jabatan->id,
            'nama' => 'Dokter Pendidik Klinis',
        ]);
    }

    #[Test]
    public function baris_tree_kebutuhan_dan_bezetting_memakai_label_bersih()
    {
        [, $child] = $this->subDokter();
        $jabatan = $this->buatJabatan('Dokter - Dokter Pendidik Klinis', $child->id);
        $unor = $this->buatUnor();
        Sotk::create(['unor_id' => $unor->id, 'jabatan_id' => $jabatan->id]);

        $rows = app(FlattenedTreeService::class)->buildFlatTree();

        $jabatanRow = collect($rows)->firstWhere('type', 'jabatan');

        $this->assertNotNull($jabatanRow);
        $this->assertSame('Dokter Pendidik Klinis', $jabatanRow['nama_jabatan']);
    }

    #[Test]
    public function laporan_pensiun_memakai_label_bersih()
    {
        [, $child] = $this->subDokter();
        $jabatan = $this->buatJabatan('Dokter - Dokter Pendidik Klinis', $child->id);
        $pegawai = $this->buatPegawai($jabatan, '1960-01-01');
        $unor = $this->buatUnor();

        PenempatanPegawai::create([
            'pegawai_id' => $pegawai->id,
            'unor_id' => $unor->id,
            'jabatan_id' => $jabatan->id,
            'tanggal_mulai' => now()->toDateString(),
            'is_active' => true,
        ]);

        $row = app(ProjectionService::class)->pegawaiMelewatiBup()->first();

        $this->assertNotNull($row);
        $this->assertSame('Dokter Pendidik Klinis', $row['jabatan']);
    }
}
