<?php

namespace Tests\Feature;

use App\Models\Unor;
use App\Models\User;
use App\Services\FlattenedTreeService;
use App\Services\ProjectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class KebutuhanControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    #[Test]
    public function admin_can_access_kebutuhan_index()
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get(route('admin.kebutuhan.index'));

        $response->assertStatus(200);
        $response->assertSee('Kebutuhan');
        $response->assertSee('Pemerintah Kota Palu');
    }

    #[Test]
    public function admin_can_export_kebutuhan_pdf()
    {
        $user = User::where('role', 'admin')->first();
        $dinkes = Unor::where('kode_unor', 'DINKES')->firstOrFail();

        $response = $this->actingAs($user)->get(
            route('admin.kebutuhan.export', ['unor_id' => $dinkes->id])
        );

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', $response->headers->get('Content-Disposition'));
    }

    #[Test]
    public function unauthenticated_user_is_redirected()
    {
        $response = $this->get(route('admin.kebutuhan.index'));

        $response->assertRedirect('/login');
    }

    #[Test]
    public function kebutuhan_shows_projection_columns()
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get(route('admin.kebutuhan.index'));

        $t = date('Y');
        $response->assertSee($t);
        $response->assertSee((string) ($t + 4));
    }

    #[Test]
    public function kebutuhan_shows_pensiun_and_kebutuhan_projections()
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get(route('admin.kebutuhan.index'));

        $response->assertSee('Proyeksi Pensiun');
        $response->assertSee('Proyeksi Kebutuhan');
    }

    #[Test]
    public function kebutuhan_shows_perangkat_daerah_filter()
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get(route('admin.kebutuhan.index'));

        $response->assertSee('Perangkat Daerah');
        $response->assertSee('Semua Perangkat Daerah');
    }

    #[Test]
    public function filtered_kebutuhan_replaces_the_root_with_the_selected_perangkat_daerah()
    {
        $user = User::where('role', 'admin')->first();
        $pd = Unor::where('nama_unor', 'Dinas Kesehatan')->firstOrFail();

        // Tanpa filter: akar pohon adalah Pemkot.
        $this->actingAs($user)->get(route('admin.kebutuhan.index'))
            ->assertSee('Pemerintah Kota Palu');

        // Difilter: akar pohon menjadi Perangkat Daerah yang dipilih, dan
        // Pemkot tidak lagi ikut. Nama PD lain tetap ada di dropdown, jadi
        // yang diperiksa adalah akar pohonnya, bukan daftar pilihan.
        $this->actingAs($user)->get(route('admin.kebutuhan.index', ['unor_id' => $pd->id]))
            ->assertOk()
            ->assertSee('Dinas Kesehatan')
            ->assertDontSee('Pemerintah Kota Palu');
    }

    #[Test]
    public function filtered_kebutuhan_carries_the_filter_into_the_children_url()
    {
        $user = User::where('role', 'admin')->first();
        $pd = Unor::where('nama_unor', 'Dinas Kesehatan')->firstOrFail();

        $response = $this->actingAs($user)->get(route('admin.kebutuhan.index', ['unor_id' => $pd->id]));

        // Tanpa ini, saat PD dibuka level barisnya dihitung dari root alami
        // sehingga indentasinya salah.
        $response->assertSee('root_unor_id=' . $pd->id, escape: false);
    }

    #[Test]
    public function kebutuhan_export_link_carries_the_active_filter()
    {
        $user = User::where('role', 'admin')->first();
        $pd = Unor::where('nama_unor', 'Dinas Kesehatan')->firstOrFail();

        $response = $this->actingAs($user)->get(route('admin.kebutuhan.index', ['unor_id' => $pd->id]));

        $response->assertSee(
            route('admin.kebutuhan.export', ['unor_id' => $pd->id]),
            escape: false
        );
    }

    #[Test]
    public function pdf_view_contains_every_tree_row_and_the_same_columns_as_the_app()
    {
        $tree = app(FlattenedTreeService::class)->buildFlatTree(withProjections: true);
        $tahunLabels = app(ProjectionService::class)->getTahunLabels();

        $html = view('admin.kebutuhan.pdf', [
            'tree' => $tree,
            'tahunLabels' => $tahunLabels,
            'opdName' => null,
            'generatedAt' => '16/11/2026 10:00',
        ])->render();

        // Dua baris header + satu baris untuk setiap entri pohon penuh.
        $this->assertSame(count($tree) + 2, substr_count($html, '<tr'));

        foreach (['No', 'Nama', 'Kelas', 'Keb.', 'Bezetting', 'Proyeksi Pensiun', 'Proyeksi Kebutuhan', 'NIP / Nama'] as $kolom) {
            $this->assertStringContainsString('>' . $kolom . '<', $html);
        }

        foreach ($tahunLabels as $tahun) {
            $this->assertStringContainsString('>' . $tahun . '<', $html);
        }

        // Baris lebih dalam ikut tampil — bukan hanya root dan anak langsung.
        $this->assertStringContainsString('Sub Bagian Keuangan', $html);
        $this->assertStringContainsString('[Unit Organisasi]', $html);
    }

    #[Test]
    public function pdf_view_follows_the_active_perangkat_daerah_filter()
    {
        $dinkes = Unor::where('kode_unor', 'DINKES')->firstOrFail();
        $tree = app(FlattenedTreeService::class)
            ->buildFlatTree(unorId: $dinkes->id, withProjections: true);

        $html = view('admin.kebutuhan.pdf', [
            'tree' => $tree,
            'tahunLabels' => app(ProjectionService::class)->getTahunLabels(),
            'opdName' => $dinkes->nama_unor,
            'generatedAt' => '16/11/2026 10:00',
        ])->render();

        $this->assertStringContainsString($dinkes->nama_unor, $html);
        $this->assertStringNotContainsString('Dinas Pendidikan', $html);
    }

    #[Test]
    public function export_without_perangkat_daerah_is_rejected()
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get(route('admin.kebutuhan.export'));

        $response->assertRedirect(route('admin.kebutuhan.index'));
        $response->assertSessionHas('error',
            'Pilih Perangkat Daerah terlebih dahulu sebelum mengunduh PDF. Ekspor seluruh OPD sekaligus terlalu besar untuk satu file.');
    }

    #[Test]
    public function export_button_is_disabled_until_a_perangkat_daerah_is_selected()
    {
        $user = User::where('role', 'admin')->first();
        $dinkes = Unor::where('kode_unor', 'DINKES')->firstOrFail();

        $tanpaFilter = $this->actingAs($user)->get(route('admin.kebutuhan.index'));
        $tanpaFilter->assertSee('Pilih Perangkat Daerah terlebih dahulu untuk mengunduh PDF');

        $denganFilter = $this->actingAs($user)->get(
            route('admin.kebutuhan.index', ['unor_id' => $dinkes->id])
        );
        $denganFilter->assertSee(
            route('admin.kebutuhan.export', ['unor_id' => $dinkes->id]),
            escape: false
        );
    }
}
