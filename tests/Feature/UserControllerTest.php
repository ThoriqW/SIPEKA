<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    }

    #[Test]
    public function tamu_diarahkan_ke_login()
    {
        $this->get(route('admin.user.index'))->assertRedirect('/login');
    }

    #[Test]
    public function admin_dapat_membuka_daftar_user()
    {
        $this->actingAs($this->admin)
            ->get(route('admin.user.index'))
            ->assertOk()
            ->assertSee('Daftar User');
    }

    #[Test]
    public function admin_melihat_tautan_edit_untuk_akun_sendiri()
    {
        $response = $this->actingAs($this->admin)->get(route('admin.user.index'));

        $response->assertOk();
        $response->assertSee(route('admin.user.edit', $this->admin), escape: false);
        $response->assertSee('Akun sendiri');
    }

    #[Test]
    public function admin_dapat_membuka_form_edit_akun_sendiri()
    {
        $response = $this->actingAs($this->admin)->get(route('admin.user.edit', $this->admin));

        $response->assertOk();
        $response->assertSee('Informasi Akun');
        $response->assertSee('name="username"', escape: false);
        // $response->assertSee('Anda tidak dapat mengubah role sendiri.');
    }

    #[Test]
    public function admin_dapat_mengubah_password_sendiri_tanpa_mengirim_role()
    {
        $response = $this->actingAs($this->admin)->put(
            route('admin.user.update', $this->admin),
            [
                'username' => $this->admin->nip,
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ],
        );

        $response->assertRedirect(route('admin.user.index'));
        $response->assertSessionHas('success', 'Profil berhasil diperbarui.');

        $fresh = $this->admin->fresh();
        $this->assertTrue(Hash::check('password-baru', $fresh->password));
        $this->assertSame(User::ROLE_ADMIN, $fresh->role);
        $this->assertTrue($fresh->is_active);
    }

    #[Test]
    public function admin_dapat_mengubah_username_sendiri_tanpa_mengubah_nama()
    {
        $response = $this->actingAs($this->admin)->put(
            route('admin.user.update', $this->admin),
            ['username' => 'admin-baru'],
        );

        $response->assertRedirect(route('admin.user.index'));
        $response->assertSessionHas('success', 'Profil berhasil diperbarui.');

        $fresh = $this->admin->fresh();
        $this->assertSame('admin-baru', $fresh->nip);
        $this->assertSame('Admin', $fresh->name);
        $this->assertTrue(Hash::check('password', $fresh->password));
    }

    #[Test]
    public function username_admin_baru_tidak_boleh_berupa_18_digit()
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.user.edit', $this->admin))
            ->put(route('admin.user.update', $this->admin), [
                'username' => '123456789012345678',
            ]);

        $response->assertRedirect(route('admin.user.edit', $this->admin));
        $response->assertSessionHasErrors('username');
        $this->assertSame('admin', $this->admin->fresh()->nip);
    }

    #[Test]
    public function username_admin_tidak_boleh_sama_dengan_nip_pegawai()
    {
        Pegawai::create([
            'nama' => 'Pegawai NIP Pendek',
            'nip' => '12345678',
            'jenis_kepegawaian' => 'PNS',
            'tanggal_lahir' => '1990-01-01',
            'golongan_pangkat' => 'III/a',
            'pendidikan' => 'D4/S1',
            'jabatan_id' => Jabatan::firstOrFail()->id,
        ]);

        $response = $this->actingAs($this->admin)->put(
            route('admin.user.update', $this->admin),
            ['username' => '12345678'],
        );

        $response->assertSessionHasErrors('username');
        $this->assertSame('admin', $this->admin->fresh()->nip);
    }

    #[Test]
    public function admin_dapat_mengubah_username_dan_password_admin_lain()
    {
        $target = User::factory()->create([
            'name' => 'Admin Dua',
            'nip' => 'admin2',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->put(
            route('admin.user.update', $target),
            [
                'role' => User::ROLE_ADMIN,
                'is_active' => 1,
                'username' => 'admin-dua-baru',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ],
        );

        $response->assertRedirect(route('admin.user.index'));
        $response->assertSessionHas('success', 'User berhasil diperbarui.');

        $fresh = $target->fresh();
        $this->assertSame('admin-dua-baru', $fresh->nip);
        $this->assertSame('Admin Dua', $fresh->name);
        $this->assertTrue(Hash::check('password-baru', $fresh->password));
    }

    #[Test]
    public function username_admin_harus_unik()
    {
        $target = User::factory()->create([
            'name' => 'Admin Dua',
            'nip' => 'admin2',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->put(
            route('admin.user.update', $target),
            [
                'role' => User::ROLE_ADMIN,
                'is_active' => 1,
                'username' => $this->admin->nip,
            ],
        );

        $response->assertSessionHasErrors('username');
        $this->assertSame('admin2', $target->fresh()->nip);
    }

    #[Test]
    public function user_biasa_tidak_dapat_mengubah_nip_lewat_username()
    {
        $pegawai = Pegawai::whereNotIn('nip', User::pluck('nip'))->firstOrFail();
        $user = User::factory()->create([
            'name' => $pegawai->nama,
            'nip' => $pegawai->nip,
            'role' => User::ROLE_USER,
            'is_active' => true,
        ]);

        $edit = $this->actingAs($this->admin)->get(route('admin.user.edit', $user));
        $edit->assertOk();
        $edit->assertDontSee('name="username"', escape: false);

        $response = $this->actingAs($this->admin)->put(
            route('admin.user.update', $user),
            [
                'role' => User::ROLE_USER,
                'is_active' => 1,
                'username' => 'coba-diubah',
            ],
        );

        $response->assertRedirect(route('admin.user.index'));
        $this->assertSame($pegawai->nip, $user->fresh()->nip);
    }

    #[Test]
    public function admin_tidak_dapat_mengubah_role_dan_status_sendiri()
    {
        $response = $this->actingAs($this->admin)->put(
            route('admin.user.update', $this->admin),
            [
                'role' => User::ROLE_USER,
                'is_active' => 0,
                'username' => $this->admin->nip,
            ],
        );

        $response->assertRedirect(route('admin.user.index'));

        $fresh = $this->admin->fresh();
        $this->assertSame(User::ROLE_ADMIN, $fresh->role);
        $this->assertTrue($fresh->is_active);
    }

    #[Test]
    public function admin_dapat_login_dengan_username_baru()
    {
        $this->actingAs($this->admin)->put(
            route('admin.user.update', $this->admin),
            [
                'username' => 'admin-login-baru',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ],
        );

        Auth::logout();

        $response = $this->post('/login', [
            'username' => 'admin-login-baru',
            'password' => 'password-baru',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($this->admin->fresh());
    }

    #[Test]
    public function admin_baru_dapat_dibuat_dengan_username_valid()
    {
        $response = $this->actingAs($this->admin)->post(route('admin.user.store'), [
            'role' => User::ROLE_ADMIN,
            'username' => 'admin-baru-store',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ]);

        $response->assertRedirect(route('admin.user.index'));
        $this->assertDatabaseHas('users', [
            'nip' => 'admin-baru-store',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    #[Test]
    public function username_18_digit_ditolak_saat_membuat_admin()
    {
        $response = $this->actingAs($this->admin)->post(route('admin.user.store'), [
            'role' => User::ROLE_ADMIN,
            'username' => '123456789012345678',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertDatabaseMissing('users', ['nip' => '123456789012345678']);
    }
}
