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
}
