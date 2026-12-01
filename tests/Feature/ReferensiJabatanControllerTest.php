<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\ReferensiJabatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReferensiJabatanControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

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

    private function buatMaster(array $data = []): ReferensiJabatan
    {
        return ReferensiJabatan::create(array_merge([
            'nama_jabatan' => 'Jabatan Uji',
            'jenis_jabatan' => 'Fungsional',
            'jenjang' => null,
            'sub_jabatan' => null,
            'kelompok' => null,
            'parent_id' => null,
        ], $data));
    }

    #[Test]
    public function store_menyimpan_kelompok_untuk_fungsional()
    {
        $response = $this->actingAs($this->user)->post(route('admin.referensi-jabatan.store'), [
            'nama_jabatan' => 'Jabatan Kesehatan Uji',
            'jenis_jabatan' => 'Fungsional',
            'parent_id' => null,
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response->assertRedirect(route('admin.referensi-jabatan.index'));

        $this->assertDatabaseHas('master_jabatan', [
            'nama_jabatan' => 'Jabatan Kesehatan Uji',
            'jenis_jabatan' => 'Fungsional',
            'kelompok' => 'Tenaga Kesehatan',
        ]);
    }

    #[Test]
    public function store_memaksa_kelompok_null_untuk_non_fungsional()
    {
        $response = $this->actingAs($this->user)->post(route('admin.referensi-jabatan.store'), [
            'nama_jabatan' => 'Jabatan Struktural Uji',
            'jenis_jabatan' => 'Struktural',
            'parent_id' => null,
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response->assertRedirect(route('admin.referensi-jabatan.index'));

        $this->assertDatabaseHas('master_jabatan', [
            'nama_jabatan' => 'Jabatan Struktural Uji',
            'jenis_jabatan' => 'Struktural',
            'kelompok' => null,
        ]);
    }

    #[Test]
    public function update_dapat_mengubah_kelompok()
    {
        $master = $this->buatMaster(['nama_jabatan' => 'Jabatan Uji Update']);

        $response = $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $master), [
            'nama_jabatan' => 'Jabatan Uji Update',
            'jenis_jabatan' => 'Fungsional',
            'parent_id' => null,
            'kelompok' => 'Tenaga Guru',
        ]);

        $response->assertRedirect(route('admin.referensi-jabatan.index'));

        $this->assertSame('Tenaga Guru', $master->fresh()->kelompok);
    }

    #[Test]
    public function create_page_dapat_dibuka()
    {
        $this->actingAs($this->user)
            ->get(route('admin.referensi-jabatan.create'))
            ->assertOk();
    }

    #[Test]
    public function edit_page_dapat_dibuka()
    {
        $master = $this->buatMaster();

        $this->actingAs($this->user)
            ->get(route('admin.referensi-jabatan.edit', $master))
            ->assertOk();
    }

    #[Test]
    public function destroy_ditolak_jika_master_masih_dipakai_jabatan()
    {
        $master = $this->buatMaster(['nama_jabatan' => 'Jabatan Terpakai']);

        Jabatan::create([
            'nama_jabatan' => 'Jabatan Terpakai',
            'kode_jabatan' => 'UJI-GUARD',
            'jenis_jabatan' => 'Fungsional',
            'kelas_jabatan' => 8,
            'jenjang' => 'Ahli Pertama',
            'master_jabatan_id' => $master->id,
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('admin.referensi-jabatan.destroy', $master));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('master_jabatan', ['id' => $master->id]);
    }

    // ─────────────────── Sub jabatan ───────────────────

    #[Test]
    public function store_membuat_sub_jabatan_dan_mewarisi_kelompok_induk()
    {
        $parent = $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response = $this->actingAs($this->user)->post(route('admin.referensi-jabatan.store'), [
            'jenis_jabatan' => 'Fungsional',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => '',
        ]);

        $response->assertRedirect(route('admin.referensi-jabatan.index'));

        $this->assertDatabaseHas('master_jabatan', [
            'nama_jabatan' => 'Dokter',
            'jenis_jabatan' => 'Fungsional',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Kesehatan',
        ]);
    }

    #[Test]
    public function store_menolak_sub_jabatan_ganda_pada_induk_yang_sama()
    {
        $parent = $this->buatMaster(['nama_jabatan' => 'Dokter']);
        $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
        ]);

        $response = $this->actingAs($this->user)->post(route('admin.referensi-jabatan.store'), [
            'jenis_jabatan' => 'Fungsional',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'dokter spesialis anak',
        ]);

        $response->assertSessionHasErrors('sub_jabatan');
        $this->assertSame(1, ReferensiJabatan::where('parent_id', $parent->id)->count());
    }

    #[Test]
    public function store_mengizinkan_nama_sub_sama_pada_induk_berbeda()
    {
        $dokter = $this->buatMaster(['nama_jabatan' => 'Dokter']);
        $guru = $this->buatMaster(['nama_jabatan' => 'Guru']);

        foreach ([$dokter, $guru] as $parent) {
            $this->actingAs($this->user)->post(route('admin.referensi-jabatan.store'), [
                'jenis_jabatan' => 'Fungsional',
                'parent_id' => $parent->id,
                'sub_jabatan' => 'Sub Uji',
            ])->assertRedirect(route('admin.referensi-jabatan.index'));
        }

        $this->assertSame(1, ReferensiJabatan::where('parent_id', $dokter->id)->count());
        $this->assertSame(1, ReferensiJabatan::where('parent_id', $guru->id)->count());
    }

    #[Test]
    public function store_menolak_sub_jabatan_tanpa_nama_sub()
    {
        $parent = $this->buatMaster(['nama_jabatan' => 'Dokter']);

        $response = $this->actingAs($this->user)->post(route('admin.referensi-jabatan.store'), [
            'jenis_jabatan' => 'Fungsional',
            'parent_id' => $parent->id,
            'sub_jabatan' => '',
        ]);

        $response->assertSessionHasErrors('sub_jabatan');
        $this->assertSame(0, ReferensiJabatan::where('parent_id', $parent->id)->count());
    }

    #[Test]
    public function store_menolak_sub_jabatan_di_bawah_induk_non_fungsional()
    {
        $parent = $this->buatMaster([
            'nama_jabatan' => 'Sekretaris',
            'jenis_jabatan' => 'Struktural',
        ]);

        $response = $this->actingAs($this->user)->post(route('admin.referensi-jabatan.store'), [
            'jenis_jabatan' => 'Fungsional',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Sub Uji',
        ]);

        $response->assertSessionHasErrors('parent_id');
    }

    #[Test]
    public function edit_page_sub_jabatan_dapat_dibuka()
    {
        $parent = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);
        $child = $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('admin.referensi-jabatan.edit', $child));

        $response->assertOk();
        $response->assertSee('Dokter Spesialis Anak');
        $response->assertSee('value="Dokter" disabled', false);
        $response->assertDontSee('name="parent_id"', false);
    }

    #[Test]
    public function edit_page_jabatan_utama_dengan_sub_menonaktifkan_input_jenis()
    {
        $parent = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);
        $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('admin.referensi-jabatan.edit', $parent));

        $response->assertOk();
        $response->assertSee('value="Fungsional" disabled', false);
        $response->assertSee('name="jenis_jabatan"', false);
    }

    #[Test]
    public function edit_page_sub_jabatan_terpakai_menonaktifkan_input_nama_sub()
    {
        $parent = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);
        $child = $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        Jabatan::create([
            'nama_jabatan' => 'Dokter - Dokter Spesialis Anak',
            'kode_jabatan' => 'UJI-SUB-PAGE',
            'jenis_jabatan' => 'Fungsional',
            'kelas_jabatan' => 8,
            'jenjang' => 'Ahli Pertama',
            'master_jabatan_id' => $child->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('admin.referensi-jabatan.edit', $child));

        $response->assertOk();
        $response->assertSee('Nama sub tidak dapat diubah');
    }

    #[Test]
    public function update_sub_jabatan_dapat_mengubah_kelompok_tanpa_duplikat()
    {
        $parent = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);
        $child = $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response = $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $child), [
            'jenis_jabatan' => 'Fungsional',
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Teknis',
        ]);

        $response->assertRedirect(route('admin.referensi-jabatan.index'));
        $this->assertSame('Tenaga Teknis', $child->fresh()->kelompok);
    }

    #[Test]
    public function update_sub_jabatan_yang_dipakai_sotk_tidak_boleh_mengubah_nama()
    {
        $parent = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);
        $child = $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        Jabatan::create([
            'nama_jabatan' => 'Dokter - Dokter Spesialis Anak',
            'kode_jabatan' => 'UJI-SUB',
            'jenis_jabatan' => 'Fungsional',
            'kelas_jabatan' => 8,
            'jenjang' => 'Ahli Pertama',
            'master_jabatan_id' => $child->id,
        ]);

        // Nama sub berubah → ditolak.
        $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $child), [
            'jenis_jabatan' => 'Fungsional',
            'sub_jabatan' => 'Dokter Spesialis Anak Baru',
            'kelompok' => 'Tenaga Kesehatan',
        ])->assertSessionHasErrors('sub_jabatan');

        // Kelompok berubah, nama sub tetap → diizinkan.
        $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $child), [
            'jenis_jabatan' => 'Fungsional',
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Teknis',
        ])->assertRedirect(route('admin.referensi-jabatan.index'));

        $this->assertSame('Tenaga Teknis', $child->fresh()->kelompok);
    }

    #[Test]
    public function update_menolak_jabatan_utama_dijadikan_sub_jabatan()
    {
        $dokter = $this->buatMaster(['nama_jabatan' => 'Dokter']);
        $guru = $this->buatMaster(['nama_jabatan' => 'Guru']);

        $response = $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $dokter), [
            'nama_jabatan' => 'Dokter',
            'jenis_jabatan' => 'Fungsional',
            'parent_id' => $guru->id,
        ]);

        $response->assertSessionHasErrors('parent_id');
        $this->assertNull($dokter->fresh()->parent_id);
    }

    #[Test]
    public function update_menolak_perubahan_jenis_induk_yang_masih_punya_sub()
    {
        $parent = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);
        $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response = $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $parent), [
            'nama_jabatan' => 'Dokter',
            'jenis_jabatan' => 'Struktural',
        ]);

        $response->assertSessionHasErrors('jenis_jabatan');
        $this->assertSame('Fungsional', $parent->fresh()->jenis_jabatan);
    }

    #[Test]
    public function update_menolak_perubahan_nama_induk_yang_masih_punya_sub()
    {
        $parent = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);
        $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response = $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $parent), [
            'nama_jabatan' => 'Dokter Baru',
            'jenis_jabatan' => 'Fungsional',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response->assertSessionHasErrors('nama_jabatan');
        $this->assertSame('Dokter', $parent->fresh()->nama_jabatan);
    }

    #[Test]
    public function update_menolak_perubahan_nama_induk_yang_dipakai_sotk()
    {
        $root = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);

        Jabatan::create([
            'nama_jabatan' => 'Dokter',
            'kode_jabatan' => 'UJI-ROOT-SOTK',
            'jenis_jabatan' => 'Fungsional',
            'kelas_jabatan' => 8,
            'jenjang' => 'Ahli Pertama',
            'master_jabatan_id' => $root->id,
        ]);

        $response = $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $root), [
            'nama_jabatan' => 'Dokter Baru',
            'jenis_jabatan' => 'Fungsional',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response->assertSessionHasErrors('nama_jabatan');
        $this->assertSame('Dokter', $root->fresh()->nama_jabatan);
    }

    #[Test]
    public function update_menolak_perubahan_jenis_induk_yang_dipakai_sotk()
    {
        $root = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);

        Jabatan::create([
            'nama_jabatan' => 'Dokter',
            'kode_jabatan' => 'UJI-ROOT-JENIS',
            'jenis_jabatan' => 'Fungsional',
            'kelas_jabatan' => 8,
            'jenjang' => 'Ahli Pertama',
            'master_jabatan_id' => $root->id,
        ]);

        $response = $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $root), [
            'nama_jabatan' => 'Dokter',
            'jenis_jabatan' => 'Struktural',
        ]);

        $response->assertSessionHasErrors('jenis_jabatan');
        $this->assertSame('Fungsional', $root->fresh()->jenis_jabatan);
    }

    #[Test]
    public function update_mengizinkan_rename_induk_yang_tidak_dipakai()
    {
        $root = $this->buatMaster(['nama_jabatan' => 'Jabatan Lama']);

        $response = $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $root), [
            'nama_jabatan' => 'Jabatan Baru',
            'jenis_jabatan' => 'Fungsional',
            'kelompok' => 'Tenaga Guru',
        ]);

        $response->assertRedirect(route('admin.referensi-jabatan.index'));
        $this->assertSame('Jabatan Baru', $root->fresh()->nama_jabatan);
        $this->assertSame('Tenaga Guru', $root->fresh()->kelompok);
    }

    #[Test]
    public function update_child_dipakai_sotk_menolak_perubahan_sub_hanya_kapitalisasi()
    {
        $parent = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);
        $child = $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        Jabatan::create([
            'nama_jabatan' => 'Dokter - Dokter Spesialis Anak',
            'kode_jabatan' => 'UJI-SUB-KAPITAL',
            'jenis_jabatan' => 'Fungsional',
            'kelas_jabatan' => 8,
            'jenjang' => 'Ahli Pertama',
            'master_jabatan_id' => $child->id,
        ]);

        $response = $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $child), [
            'jenis_jabatan' => 'Fungsional',
            'sub_jabatan' => 'dokter spesialis anak',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response->assertSessionHasErrors('sub_jabatan');
        $this->assertSame('Dokter Spesialis Anak', $child->fresh()->sub_jabatan);
    }

    #[Test]
    public function update_child_dipakai_sotk_tanpa_input_sub_tetap_dapat_mengubah_kelompok()
    {
        $parent = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);
        $child = $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        Jabatan::create([
            'nama_jabatan' => 'Dokter - Dokter Spesialis Anak',
            'kode_jabatan' => 'UJI-SUB-TANPA-INPUT',
            'jenis_jabatan' => 'Fungsional',
            'kelas_jabatan' => 8,
            'jenjang' => 'Ahli Pertama',
            'master_jabatan_id' => $child->id,
        ]);

        $response = $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $child), [
            'jenis_jabatan' => 'Fungsional',
            'kelompok' => 'Tenaga Teknis',
        ]);

        $response->assertRedirect(route('admin.referensi-jabatan.index'));
        $this->assertSame('Tenaga Teknis', $child->fresh()->kelompok);
        $this->assertSame('Dokter Spesialis Anak', $child->fresh()->sub_jabatan);
    }

    #[Test]
    public function update_child_tanpa_sotk_menolak_sub_kosong()
    {
        $parent = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);
        $child = $this->buatMaster([
            'nama_jabatan' => 'Dokter',
            'parent_id' => $parent->id,
            'sub_jabatan' => 'Dokter Spesialis Anak',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response = $this->actingAs($this->user)->put(route('admin.referensi-jabatan.update', $child), [
            'jenis_jabatan' => 'Fungsional',
            'sub_jabatan' => '',
            'kelompok' => 'Tenaga Kesehatan',
        ]);

        $response->assertSessionHasErrors('sub_jabatan');
        $this->assertSame('Dokter Spesialis Anak', $child->fresh()->sub_jabatan);
    }

    #[Test]
    public function edit_page_jabatan_utama_dipakai_sotk_menonaktifkan_nama_dan_jenis()
    {
        $root = $this->buatMaster(['nama_jabatan' => 'Dokter', 'kelompok' => 'Tenaga Kesehatan']);

        Jabatan::create([
            'nama_jabatan' => 'Dokter',
            'kode_jabatan' => 'UJI-ROOT-PAGE',
            'jenis_jabatan' => 'Fungsional',
            'kelas_jabatan' => 8,
            'jenjang' => 'Ahli Pertama',
            'master_jabatan_id' => $root->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('admin.referensi-jabatan.edit', $root));

        $response->assertOk();
        $response->assertSee('value="Dokter" disabled', false);
        $response->assertSee('value="Fungsional" disabled', false);
        $response->assertSee('name="nama_jabatan"', false);
        $response->assertSee('name="jenis_jabatan"', false);
    }
}
