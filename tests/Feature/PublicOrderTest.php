<?php

namespace Tests\Feature;

use App\Models\Konser;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\PesananService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesBookingFixtures;
use Tests\TestCase;

class PublicOrderTest extends TestCase
{
    use CreatesBookingFixtures, RefreshDatabase;

    public function test_guest_blade_booking_confirmation_never_needs_admin_login(): void
    {
        [$concert, $category] = $this->concert();
        $this->get(route('pesanan.create', $concert))->assertOk();
        $payload = $this->payload($category);
        $this->post(route('pesanan.store', $concert), $payload)->assertRedirect(route('pesanan.konfirmasi'));
        $order = Pesanan::firstOrFail();
        $this->get(route('pesanan.konfirmasi'))->assertOk()->assertSee($order->kode_pesanan)
            ->assertDontSee($order->email)->assertDontSee($order->nama_pemesan);
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertGuest();
        $this->get('/pesanan')->assertRedirect('/login');
        $this->getJson('/api/admin/pesanan')->assertUnauthorized();
    }

    public function test_confirmation_without_booking_session_does_not_expose_any_order(): void
    {
        [$concert, $category] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category));
        $this->get(route('pesanan.konfirmasi'))->assertNotFound()->assertDontSee($order->kode_pesanan);
    }

    public function test_public_tracking_has_exact_minimal_schema_and_private_cache_policy(): void
    {
        [$concert, $category] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category));
        $response = $this->getJson('/api/pesanan/cek/'.strtolower($order->kode_pesanan))->assertOk();
        $expected = ['kode_pesanan', 'konser', 'jenis_tiket', 'jumlah', 'harga_satuan', 'total', 'status', 'dibuat'];
        $keys = array_keys($response->json('data'));
        sort($expected);
        sort($keys);
        $this->assertSame($expected, $keys);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $response->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_invalid_codes_have_the_same_clear_message(): void
    {
        foreach (['', 'short', 'AAAAAAAAAAAA', 'invalid-code'] as $code) {
            $this->getJson('/api/pesanan/cek/'.$code)->assertNotFound()->assertExactJson(['message' => 'Kode pesanan tidak ditemukan.']);
        }
    }

    public function test_web_tracking_paid_and_cancelled_orders_without_personal_data(): void
    {
        [$concert, $category] = $this->concert();
        $service = app(PesananService::class);
        $paid = $service->buat($concert, $this->payload($category));
        $cancelled = $service->buat($concert, $this->payload($category));
        $service->bayar($paid);
        $service->batal($cancelled);
        foreach ([[$paid, 'lunas', 'Lunas'], [$cancelled, 'batal', 'Batal']] as [$order, $status, $label]) {
            $this->post(route('pesanan.cari'), ['kode' => strtolower($order->kode_pesanan)])->assertOk()
                ->assertSee($label)->assertSee($order->kode_pesanan)->assertDontSee($order->email);
            $this->getJson('/api/pesanan/cek/'.$order->kode_pesanan)->assertOk()->assertJsonPath('data.status', $status);
        }
        $this->post(route('pesanan.cari'), ['kode' => 'short'])->assertNotFound()->assertSee('Kode pesanan tidak ditemukan.');
    }

    public function test_lookup_rate_limit_does_not_reveal_codes(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/api/pesanan/cek/AAAAAAAAAAAA')->assertNotFound();
        }
        $this->getJson('/api/pesanan/cek/AAAAAAAAAAAA')->assertStatus(429);
    }

    public function test_seeded_orders_have_unique_valid_codes_and_aggregates(): void
    {
        config(['admin.email' => null, 'admin.password' => null]);
        $this->seed(DatabaseSeeder::class);
        $orders = Pesanan::all();
        $this->assertCount(6, $orders);
        $this->assertCount(6, $orders->pluck('kode_pesanan')->unique());
        foreach ($orders as $order) {
            $this->assertMatchesRegularExpression('/^[A-Z0-9]{12}$/', $order->kode_pesanan);
        }
        foreach (Konser::with('ticketTypes')->get() as $concert) {
            $this->assertSame((int) $concert->ticketTypes->sum('sisa'), $concert->sisa);
        }
    }

    public function test_public_checkout_hides_identity_and_ignores_supplied_code_without_purchase_limit_or_replay(): void
    {
        [$concert, $category] = $this->concert(20);
        $payload = [...$this->payload($category, 6), 'kode_pesanan' => 'AAAAAAAAAAAA'];
        $first = $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertCreated();
        $second = $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertCreated();
        foreach ([$first, $second] as $response) {
            foreach (['id', 'email', 'nama_pemesan', 'konser_id', 'ticket_type_id'] as $key) {
                $response->assertJsonMissingPath('data.'.$key);
            }
            $this->assertNotSame('AAAAAAAAAAAA', $response->json('data.kode_pesanan'));
        }
        $this->assertNotSame($first->json('data.kode_pesanan'), $second->json('data.kode_pesanan'));
        $this->assertDatabaseCount('pesanans', 2);
        $this->assertSame(8, $category->fresh()->sisa);
    }

    public function test_web_lookup_rejects_array_input_and_is_rate_limited(): void
    {
        $this->get(route('pesanan.cek'))->assertOk();
        $this->post(route('pesanan.cari'), ['kode' => ['AAAAAAAAAAAA']])->assertNotFound();
        for ($i = 1; $i < 30; $i++) {
            $this->post(route('pesanan.cari'), ['kode' => 'short'])->assertNotFound();
        }
        $this->post(route('pesanan.cari'), ['kode' => 'short'])->assertStatus(429);
    }

    public function test_admin_order_resource_remains_available_to_authenticated_admin(): void
    {
        [$concert, $category] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category));
        Sanctum::actingAs(User::factory()->create(), ['pesanan:baca']);
        $this->getJson('/api/admin/pesanan')->assertOk()->assertJsonPath('data.0.email', $order->email)
            ->assertJsonPath('data.0.id', $order->id)->assertJsonPath('data.0.kode_pesanan', $order->kode_pesanan);
        $this->actingAs(User::factory()->create())->get('/pesanan')->assertOk()->assertSee($order->kode_pesanan);
    }
}
