<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Services\PesananService;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\DatabaseSafety;
use Tests\TestCase;

class KategoriTiketMigrationTest extends TestCase
{
    protected function tearDown(): void
    {
        if ($this->app) {
            DatabaseSafety::assertSafe($this->app);
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    public function test_baseline_upgrade_preserves_order_prices_and_backfills_regular_category(): void
    {
        DatabaseSafety::assertSafe($this->app);
        Artisan::call('db:wipe', ['--force' => true]);
        $paths = array_map(fn ($file) => 'database/migrations/'.basename($file), array_filter(
            glob(database_path('migrations/*.php')), fn ($file) => basename($file) < '2026_11_25'
        ));
        Artisan::call('migrate', ['--path' => $paths, '--force' => true]);
        $promoter = DB::table('promotors')->insertGetId(['nama' => 'Legacy', 'kontak' => 'legacy@example.test']);
        $concert = DB::table('konsers')->insertGetId(['promotor_id' => $promoter, 'nama' => 'Legacy', 'kota' => 'Solo', 'harga' => 100000, 'sisa' => 8, 'tanggal' => '2027-01-01']);
        $id = DB::table('pesanans')->insertGetId(['konser_id' => $concert, 'nama_pemesan' => 'Legacy buyer', 'email' => 'buyer@example.test', 'jumlah' => 2, 'harga_satuan' => 75000, 'total' => 150000, 'status' => 'menunggu_bayar']);
        $before = (array) DB::table('pesanans')->find($id);
        Artisan::call('migrate', ['--force' => true]);
        $after = (array) DB::table('pesanans')->find($id);
        foreach ($before as $key => $value) {
            $this->assertSame($value, $after[$key], $key);
        }
        $this->assertDatabaseHas('ticket_types', ['id' => $after['ticket_type_id'], 'konser_id' => $concert, 'nama' => 'Reguler', 'harga' => 100000, 'sisa' => 8]);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{12}$/', $after['kode_pesanan']);
        $this->getJson('/api/pesanan/cek/'.$after['kode_pesanan'])->assertOk()->assertJsonPath('data.total', 150000);
        $order = Pesanan::findOrFail($id);
        $this->assertTrue(app(PesananService::class)->batal($order));
        $this->assertDatabaseHas('ticket_types', ['id' => $after['ticket_type_id'], 'sisa' => 10]);
        $this->assertTrue(Schema::hasTable('activity_logs'));
        // Roll back the six additive A/G/I/J migrations, preserving baseline history.
        Artisan::call('migrate:rollback', ['--step' => 6, '--force' => true]);
        $this->assertFalse(Schema::hasTable('ticket_types'));
        $this->assertFalse(Schema::hasColumn('pesanans', 'ticket_type_id'));
        $this->assertDatabaseHas('pesanans', ['id' => $id, 'harga_satuan' => 75000, 'total' => 150000]);
    }
}
