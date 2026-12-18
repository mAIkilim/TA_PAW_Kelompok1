<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Services\PesananService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesBookingFixtures;
use Tests\TestCase;

class BookingIntegrationTest extends TestCase
{
    use CreatesBookingFixtures, RefreshDatabase;

    public function test_matching_retries_have_separate_rate_budget_from_new_bookings(): void
    {
        [$concert, $category] = $this->concert(100);
        $payload = $this->payload($category, 1);
        $url = "/api/konser/$concert->id/pesanan";
        $first = $this->postJson($url, $payload)->assertCreated()->json();
        for ($i = 0; $i < 20; $i++) {
            RateLimiter::hit('booking:new:127.0.0.1', 60);
        }
        $this->postJson($url, $payload)->assertCreated()->assertExactJson($first);
        $this->postJson($url, [...$payload, 'jumlah' => 2])->assertTooManyRequests()->assertHeader('Retry-After')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->postJson($url, $this->payload($category, 1))->assertTooManyRequests();
        for ($i = 0; $i < 60; $i++) {
            RateLimiter::hit('booking:replay:127.0.0.1', 60);
        }
        $this->postJson($url, $payload)->assertTooManyRequests();
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(99, $category->fresh()->sisa);
    }

    public function test_web_double_submit_replays_and_changed_payload_renders_conflict_without_code(): void
    {
        [$concert, $category] = $this->concert();
        $payload = $this->payload($category);
        $this->post(route('pesanan.store', $concert), $payload)->assertRedirect(route('pesanan.konfirmasi'));
        $order = Pesanan::firstOrFail();
        $this->post(route('pesanan.store', $concert), $payload)->assertRedirect(route('pesanan.konfirmasi'))->assertSessionHas('last_booking_code', $order->kode_pesanan);
        $this->post(route('pesanan.store', $concert), [...$payload, 'jumlah' => 1])->assertStatus(409)->assertSee('Data pemesanan berbeda')->assertDontSee($order->kode_pesanan);
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(8, $category->fresh()->sisa);
    }

    public function test_replay_survives_new_service_session_and_cache_clear_without_exposing_hashes(): void
    {
        [$concert, $category] = $this->concert();
        $payload = $this->payload($category);
        $order = app(PesananService::class)->buat($concert, $payload);
        $snapshot = $order->booking_response;
        Cache::flush();
        session()->flush();
        $replay = app(PesananService::class)->buat($concert->fresh(), $payload);
        $this->assertSame($order->id, $replay->id);
        $this->assertSame($snapshot, $replay->booking_response);
        $this->assertSame(hash('sha256', $payload['action_key']), $order->booking_key_hash);
        foreach (['booking_key_hash', 'booking_fingerprint', 'booking_response'] as $field) {
            $this->assertArrayNotHasKey($field, $order->toArray());
        }
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(8, $category->fresh()->sisa);
        $this->assertTrue(Schema::hasTable('activity_logs'));
    }

    public function test_order_code_collision_retries_within_three_attempts_without_extra_stock_deduction(): void
    {
        [$concert, $category] = $this->concert(20);
        $existing = app(PesananService::class)->buat($concert, $this->payload($category, 1));
        $attempts = 0;
        Pesanan::creating(function (Pesanan $order) use ($existing, &$attempts) {
            if (++$attempts < 3) {
                $order->kode_pesanan = $existing->kode_pesanan;
            }
        });
        $created = app(PesananService::class)->buat($concert, $this->payload($category, 2));
        $this->assertSame(3, $attempts);
        $this->assertNotSame($existing->kode_pesanan, $created->kode_pesanan);
        $this->assertDatabaseCount('pesanans', 2);
        $this->assertSame(17, $category->fresh()->sisa);
        $this->assertSame(17, $concert->fresh()->sisa);
    }

    public function test_exhausted_code_collision_rolls_back_all_three_attempts(): void
    {
        [$concert, $category] = $this->concert();
        $existing = app(PesananService::class)->buat($concert, $this->payload($category, 1));
        $attempts = 0;
        Pesanan::creating(function (Pesanan $order) use ($existing, &$attempts) {
            $attempts++;
            $order->kode_pesanan = $existing->kode_pesanan;
        });
        try {
            app(PesananService::class)->buat($concert, $this->payload($category));
            $this->fail('Expected unique code collision');
        } catch (UniqueConstraintViolationException) {
            $this->assertSame(3, $attempts);
        }
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(9, $category->fresh()->sisa);
        $this->assertSame(9, $concert->fresh()->sisa);
    }

    public function test_same_key_conflicts_on_changed_identity_category_or_over_limit_quantity(): void
    {
        [$concert, $category] = $this->concert(20);
        $other = $concert->ticketTypes()->create(['nama' => 'Reguler', 'harga' => 100000, 'sisa' => 20]);
        $payload = $this->payload($category);
        $url = "/api/konser/$concert->id/pesanan";
        $first = $this->postJson($url, $payload)->assertCreated();
        foreach ([['nama_pemesan' => 'Another buyer'], ['email' => 'other@example.test'], ['ticket_type_id' => $other->id], ['jumlah' => 6]] as $change) {
            $this->postJson($url, [...$payload, ...$change])->assertStatus(409)->assertDontSee($first->json('data.kode_pesanan'));
        }
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(18, $category->fresh()->sisa);
        $this->assertSame(20, $other->fresh()->sisa);
        $this->assertSame(38, $concert->fresh()->sisa);
    }

    public function test_missing_snapshot_fails_closed_and_does_not_create_another_order(): void
    {
        [$concert, $category] = $this->concert();
        $payload = $this->payload($category);
        $order = app(PesananService::class)->buat($concert, $payload);
        $order->forceFill(['booking_response' => null])->save();
        $this->postJson("/api/konser/$concert->id/pesanan", $payload)->assertStatus(409);
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(8, $category->fresh()->sisa);
    }

    public function test_blade_form_keeps_key_after_validation_and_declares_purchase_cap(): void
    {
        [$concert, $category] = $this->concert();
        $page = $this->get(route('pesanan.create', $concert))->assertOk()->assertSee('max="5"', false)->assertSee('bookingSubmit');
        preg_match('/name="action_key" value="([^"]+)"/', $page->getContent(), $matches);
        $this->assertNotEmpty($matches[1]);
        $payload = $this->payload($category, 6, $matches[1]);
        $this->from(route('pesanan.create', $concert))->post(route('pesanan.store', $concert), $payload)->assertSessionHasErrors('jumlah')->assertSessionHasInput('action_key', $matches[1]);
        $this->get(route('pesanan.create', $concert))->assertOk()->assertSee('value="'.$matches[1].'"', false);
        $this->assertDatabaseCount('pesanans', 0);
        $this->assertSame(10, $category->fresh()->sisa);
    }
}
