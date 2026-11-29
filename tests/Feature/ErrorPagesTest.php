<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_error_page_renders_the_branded_heading_and_favicon(): void
    {
        $pages = [
            'errors.403' => 'Akses Ditolak',
            'errors.404' => 'Halaman Tidak Ditemukan',
            'errors.419' => 'Sesi Anda Telah Berakhir',
            'errors.500' => 'Terjadi Kesalahan pada Server',
            'errors.503' => 'Sedang Dalam Pemeliharaan',
        ];

        foreach ($pages as $view => $heading) {
            $response = $this->view($view);

            $response->assertSee($heading);
            $response->assertSee('<title>'.$heading.' - '.config('app.name').'</title>', false);
            $response->assertSee('favicon.ico');
            $response->assertDontSee('- Laravel');
        }
    }

    public function test_error_pages_link_back_with_named_routes(): void
    {
        $this->view('errors.404')
            ->assertSee(route('beranda'), false)
            ->assertSee(route('lapangan'), false);

        $this->view('errors.403')
            ->assertSee(route('beranda'), false)
            ->assertSee(route('kontak'), false);

        $this->view('errors.419')
            ->assertSee('Muat Ulang Halaman')
            ->assertSee(route('login'), false);

        $this->view('errors.500')
            ->assertSee('Coba Lagi')
            ->assertSee(route('beranda'), false);

        $this->view('errors.503')
            ->assertSee('Coba Lagi');
    }

    public function test_missing_pages_use_the_custom_404_view(): void
    {
        config(['app.debug' => false]);

        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kembali ke Beranda');
    }

    public function test_users_without_permission_see_the_custom_403_view(): void
    {
        config(['app.debug' => false]);

        $customer = User::factory()->create([
            'role' => UserRole::Customer,
        ]);

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('Akses Ditolak');
    }
}
