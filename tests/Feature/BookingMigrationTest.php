<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesBookingFixtures;
use Tests\Support\DatabaseSafety;
use Tests\TestCase;

class BookingMigrationTest extends TestCase
{
    use CreatesBookingFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        DatabaseSafety::assertSafe($this->app);
        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        if ($this->app) {
            DatabaseSafety::assertSafe($this->app);
            Artisan::call('migrate:fresh', ['--force' => true]);
            RefreshDatabaseState::$migrated = false;
        }
        parent::tearDown();
    }

    public function test_upgrade_preserves_legacy_orders_and_nullable_keys_and_rolls_back(): void
    {
        [$concert, $category] = $this->concert();
        $migration = require database_path('migrations/2026_12_14_000001_add_booking_idempotency_to_pesanans_table.php');
        $migration->down();
        foreach (['lunas', 'batal', 'menunggu_bayar'] as $status) {
            Pesanan::create(['konser_id' => $concert->id, 'ticket_type_id' => $category->id,
                'nama_pemesan' => 'History', 'email' => 'history@example.test', 'jumlah' => 2,
                'harga_satuan' => 123000, 'total' => 246000, 'status' => $status]);
        }
        $before = DB::table('pesanans')->orderBy('id')->get();
        $migration->up();
        foreach ($before as $row) {
            $after = (array) DB::table('pesanans')->find($row->id);
            foreach (['booking_key_hash', 'booking_fingerprint', 'booking_response'] as $field) {
                $this->assertNull($after[$field]);
                unset($after[$field]);
            }
            $this->assertSame((array) $row, $after);
        }
        $this->assertDatabaseCount('pesanans', 3);
        $migration->down();
        $this->assertFalse(Schema::hasColumn('pesanans', 'booking_key_hash'));
        $this->assertEquals($before, DB::table('pesanans')->orderBy('id')->get());
        $migration->up();
    }
}
