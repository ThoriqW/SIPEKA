<?php

namespace Tests\Feature;

use App\Models\Unor;
use App\Models\User;
use App\Services\FlattenedTreeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BezettingControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    #[Test]
    public function authenticated_user_can_access_bezetting_index()
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get(route('admin.bezetting.index'));

        $response->assertStatus(200);
        $response->assertSee('Bezetting');
        $response->assertSee('Pemerintah Kota Palu');
    }

    #[Test]
    public function admin_sees_all_opd_in_bezetting()
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get(route('admin.bezetting.index'));

        $response->assertSee('Dinas Pendidikan');
        $response->assertSee('Dinas Kesehatan');
    }

    #[Test]
    public function admin_can_export_bezetting_pdf()
    {
        $user = User::where('role', 'admin')->first();
        $dinkes = Unor::where('kode_unor', 'DINKES')->firstOrFail();

        $response = $this->actingAs($user)->get(
            route('admin.bezetting.export', ['unor_id' => $dinkes->id])
        );

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', $response->headers->get('Content-Disposition'));
    }

    #[Test]
    public function export_without_perangkat_daerah_is_rejected()
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get(route('admin.bezetting.export'));

        $response->assertRedirect(route('admin.bezetting.index'));
        $response->assertSessionHas('error',
            'Pilih Perangkat Daerah terlebih dahulu sebelum mengunduh PDF. Ekspor seluruh OPD sekaligus terlalu besar untuk satu file.');
    }

    #[Test]
    public function export_button_is_disabled_until_a_perangkat_daerah_is_selected()
    {
        $user = User::where('role', 'admin')->first();
        $dinkes = Unor::where('kode_unor', 'DINKES')->firstOrFail();

        $tanpaFilter = $this->actingAs($user)->get(route('admin.bezetting.index'));
        $tanpaFilter->assertSee('Pilih Perangkat Daerah terlebih dahulu untuk mengunduh PDF');

        $denganFilter = $this->actingAs($user)->get(
            route('admin.bezetting.index', ['unor_id' => $dinkes->id])
        );
        $denganFilter->assertSee(
            route('admin.bezetting.export', ['unor_id' => $dinkes->id]),
            escape: false
        );
    }

    #[Test]
    public function pdf_view_contains_every_tree_row_and_the_same_columns_as_the_app()
    {
        $tree = app(FlattenedTreeService::class)->buildFlatTree(withProjections: false);

        $html = view('admin.bezetting.pdf', [
            'tree' => $tree,
            'opdName' => null,
            'generatedAt' => '16/11/2026 10:00',
        ])->render();

        // Satu baris header + satu baris untuk setiap entri pohon penuh.
        $this->assertSame(count($tree) + 1, substr_count($html, '<tr'));

        foreach (['No', 'Nama', 'Kelas', 'Kebutuhan', 'Bezetting', 'Selisih', 'NIP / Nama'] as $kolom) {
            $this->assertStringContainsString('>' . $kolom . '<', $html);
        }

        // Baris lebih dalam ikut tampil — bukan hanya root dan anak langsung.
        $this->assertStringContainsString('Sub Bagian Keuangan', $html);
        $this->assertStringContainsString('[Unit Organisasi]', $html);
        $this->assertStringContainsString('—', $html); // pemisah NIP — nama pegawai
    }

    #[Test]
    public function pdf_view_follows_the_active_perangkat_daerah_filter()
    {
        $dinkes = Unor::where('kode_unor', 'DINKES')->firstOrFail();
        $tree = app(FlattenedTreeService::class)
            ->buildFlatTree(unorId: $dinkes->id, withProjections: false);

        $html = view('admin.bezetting.pdf', [
            'tree' => $tree,
            'opdName' => $dinkes->nama_unor,
            'generatedAt' => '16/11/2026 10:00',
        ])->render();

        $this->assertStringContainsString($dinkes->nama_unor, $html);
        $this->assertStringNotContainsString('Dinas Pendidikan', $html);
    }

    #[Test]
    public function unauthenticated_user_is_redirected_from_bezetting()
    {
        $response = $this->get(route('admin.bezetting.index'));

        $response->assertRedirect('/login');
    }

    #[Test]
    public function bezetting_does_not_show_projections()
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get(route('admin.bezetting.index'));

        // Bezetting tidak lagi menampilkan kolom proyeksi (pindah ke Kebutuhan)
        $response->assertDontSee('Proyeksi Pensiun');
        $response->assertDontSee('Proyeksi Kebutuhan');
    }

    #[Test]
    public function bezetting_shows_opd_filter_for_admin()
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get(route('admin.bezetting.index'));

        $response->assertSee('Perangkat Daerah');
        $response->assertSee('Semua Perangkat Daerah');
    }

    #[Test]
    public function admin_can_filter_bezetting_by_opd()
    {
        $user = User::where('role', 'admin')->first();
        $pd = Unor::where('nama_unor', 'Dinas Kesehatan')->firstOrFail();

        // Tanpa filter: akar pohon adalah Pemkot.
        $this->actingAs($user)->get(route('admin.bezetting.index'))
            ->assertSee('Pemerintah Kota Palu');

        // Difilter: akar pohon menjadi Perangkat Daerah yang dipilih, dan
        // Pemkot tidak lagi ikut. Nama PD lain tetap ada di dropdown, jadi
        // yang diperiksa adalah akar pohonnya, bukan daftar pilihan.
        $this->actingAs($user)->get(route('admin.bezetting.index', ['unor_id' => $pd->id]))
            ->assertOk()
            ->assertSee('Dinas Kesehatan')
            ->assertDontSee('Pemerintah Kota Palu');
    }

    #[Test]
    public function bezetting_has_expand_collapse_functionality()
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get(route('admin.bezetting.index'));

        $response->assertSee('treeData');
        $response->assertSee('expandedItems');
        // Phase 1: cursor-pointer mungkin tidak dirender karena tree flat (semua level 1)
        $response->assertSee('data-level');
    }
}
