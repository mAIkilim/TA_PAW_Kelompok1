<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesBookingFixtures;
use Tests\TestCase;

class MidnightVioletUiTest extends TestCase
{
    use CreatesBookingFixtures, RefreshDatabase;

    public function test_public_templates_render_with_existing_routes_and_checkout_contract(): void
    {
        [$concert] = $this->concert();
        foreach (['/', '/konser', '/konser/'.$concert->id, '/konser/'.$concert->id.'/pesan', '/cek-pesanan', '/login', '/tentang', '/kontak'] as $url) {
            $this->get($url)->assertOk()->assertSee('css/style.css')->assertSee('main-content');
        }
        $this->get('/')->assertSee('data-discovery', false)->assertSee('css/discovery.css');
        $this->get('/konser/'.$concert->id.'/pesan')->assertSee('name="action_key"', false)->assertSee('name="ticket_type_id"', false);
    }

    public function test_admin_templates_and_pdf_render_without_importing_source_backend(): void
    {
        [$concert, $category] = $this->concert();
        $this->postJson('/api/konser/'.$concert->id.'/pesanan', $this->payload($category))->assertCreated();
        $this->actingAs(User::factory()->create());
        foreach (['/', '/konser', '/konser/create', '/konser/'.$concert->id.'/edit', '/konser/'.$concert->id.'/jenis-tiket', '/promotor', '/promotor/create', '/promotor/'.$concert->promotor_id.'/edit', '/pesanan', '/laporan', '/akun/password', '/admin/activity-logs'] as $url) {
            $this->get($url)->assertOk()->assertSee('adminSidebar')->assertSee('sidebarToggle');
        }
        $this->get('/laporan?status=menunggu_bayar')->assertOk()->assertSee('status=menunggu_bayar', false);
        $pdf = $this->get('/laporan/pdf?status=menunggu_bayar')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }
}
