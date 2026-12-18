<?php

namespace Tests\Feature;

use App\Models\Konser;
use App\Models\Pesanan;
use App\Models\TicketType;
use App\Models\User;
use App\Services\PesananService;
use App\Services\TicketInventoryService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesBookingFixtures;
use Tests\TestCase;

class KategoriTiketIntegrationTest extends TestCase
{
    use CreatesBookingFixtures, RefreshDatabase;

    public function test_admin_can_create_edit_and_delete_unused_category(): void
    {
        [$concert] = $this->concert();
        $this->get(route('jenis-tiket.index', $concert))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->post(route('jenis-tiket.store', $concert), ['nama' => 'Festival', 'harga' => 90000, 'sisa' => 6])->assertSessionHas('success');
        $category = TicketType::where('nama', 'Festival')->firstOrFail();
        $this->assertSame(16, $concert->fresh()->sisa);
        $this->put(route('jenis-tiket.update', $category), ['nama' => 'Festival Baru', 'harga' => 110000, 'sisa' => 8])->assertSessionHas('success');
        $this->assertSame(18, $concert->fresh()->sisa);
        $this->assertSame(110000, $category->fresh()->harga);
        $this->delete(route('jenis-tiket.destroy', $category))->assertSessionHas('success');
        $this->assertSame(10, $concert->fresh()->sisa);
    }

    public function test_api_cancel_twice_only_restores_stock_once_and_keeps_historical_price(): void
    {
        [$concert, $category] = $this->concert();
        $order = app(PesananService::class)->buat($concert, $this->payload($category));
        app(TicketInventoryService::class)->update($category, ['harga' => 300000]);
        Sanctum::actingAs(User::factory()->create(), ['pesanan:batal']);
        $this->patchJson("/api/pesanan/$order->id/batal")->assertOk()->assertJsonPath('data.status', 'batal')->assertJsonPath('data.total', 400000);
        $this->patchJson("/api/pesanan/$order->id/batal")->assertStatus(409);
        $this->assertSame(10, $category->fresh()->sisa);
        $this->assertSame(10, $concert->fresh()->sisa);
    }

    public function test_booking_failure_rolls_back_order_and_inventory(): void
    {
        [$concert, $category] = $this->concert();
        $fail = true;
        TicketType::updated(function () use (&$fail) {
            if ($fail) {
                throw new \RuntimeException('Simulated stock failure');
            }
        });
        try {
            app(PesananService::class)->buat($concert, $this->payload($category));
            $this->fail('Booking must roll back');
        } catch (\RuntimeException $error) {
            $this->assertSame('Simulated stock failure', $error->getMessage());
        } finally {
            $fail = false;
        }
        $this->assertDatabaseCount('pesanans', 0);
        $this->assertSame(10, $category->fresh()->sisa);
        $this->assertSame(10, $concert->fresh()->sisa);
    }

    public function test_feature_a_g_i_remain_available_with_j(): void
    {
        [$concert, $category] = $this->concert(20);
        $this->postJson("/api/konser/$concert->id/pesanan", $this->payload($category, 5))->assertCreated()->assertJsonPath('data.jumlah', 5);
        $this->assertSame(15, $category->fresh()->sisa);
        $this->assertTrue(Schema::hasTable('activity_logs'));
        $this->assertTrue(Schema::hasColumn('pesanans', 'booking_key_hash'));
        $this->assertTrue(Route::has('pesanan.konfirmasi'));
    }

    public function test_blade_pages_expose_category_price_and_stock(): void
    {
        [$concert] = $this->concert();
        $this->get("/konser/$concert->id")->assertOk()->assertSee('VIP')->assertSee('200.000');
        $this->get(route('pesanan.create', $concert))->assertOk()->assertSee('name="ticket_type_id"', false)->assertSee('sisa 10');
        $this->actingAs(User::factory()->create())->get(route('jenis-tiket.index', $concert))->assertOk()->assertSee('VIP');
    }

    public function test_category_validation_and_concert_metadata_cannot_overwrite_stock(): void
    {
        [$concert, $category] = $this->concert();
        $this->actingAs(User::factory()->create());
        $this->post(route('jenis-tiket.store', $concert), ['nama' => 'Invalid', 'harga' => -1, 'sisa' => -1])->assertSessionHasErrors(['harga', 'sisa']);
        $data = $concert->only(['promotor_id', 'nama', 'kota', 'harga', 'tanggal']);
        $this->put("/konser/$concert->id", [...$data, 'sisa' => 900])->assertSessionHasErrors('sisa');
        $this->put("/konser/$concert->id", [...$data, 'nama' => 'New title'])->assertSessionHas('success');
        $this->assertSame(10, $concert->fresh()->sisa);
        $this->assertSame(10, $category->fresh()->sisa);
    }

    public function test_seeders_produce_consistent_category_stock_and_orders(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('konsers', 5);
        $this->assertDatabaseCount('ticket_types', 10);
        $this->assertDatabaseCount('pesanans', 6);
        foreach (Konser::all() as $concert) {
            $this->assertSame((int) $concert->ticketTypes()->sum('sisa'), $concert->sisa);
        }
        foreach (Pesanan::with('ticketType')->get() as $order) {
            $this->assertNotNull($order->ticketType);
            $this->assertSame($order->konser_id, $order->ticketType->konser_id);
            $this->assertSame($order->jumlah * $order->harga_satuan, $order->total);
        }
    }
}
