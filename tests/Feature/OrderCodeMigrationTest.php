<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesBookingFixtures;
use Tests\Support\DatabaseSafety;
use Tests\TestCase;

class OrderCodeMigrationTest extends TestCase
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

    public function test_upgrade_backfills_distinct_codes_preserves_history_and_rolls_back(): void
    {
        [$concert, $category] = $this->concert();
        $migration = require database_path('migrations/2026_11_25_060000_add_kode_pesanan_to_pesanans_table.php');
        $migration->down();
        $ids = [];
        foreach (['lunas', 'batal', 'menunggu_bayar'] as $status) {
            $ids[] = DB::table('pesanans')->insertGetId([
                'konser_id' => $concert->id, 'ticket_type_id' => $category->id,
                'nama_pemesan' => 'Legacy', 'email' => 'legacy@example.test',
                'jumlah' => 2, 'harga_satuan' => 123, 'total' => 246, 'status' => $status,
            ]);
        }
        $before = DB::table('pesanans')->orderBy('id')->get();
        $migration->up();
        $codes = [];
        foreach ($before as $row) {
            $after = (array) DB::table('pesanans')->find($row->id);
            $codes[] = $after['kode_pesanan'];
            $this->assertMatchesRegularExpression('/^[A-Z0-9]{12}$/', $after['kode_pesanan']);
            unset($after['kode_pesanan']);
            $this->assertSame((array) $row, $after);
        }
        $this->assertCount(3, array_unique($codes));
        try {
            DB::transaction(fn () => DB::table('pesanans')->where('id', $ids[1])->update(['kode_pesanan' => $codes[0]]));
            $this->fail('Duplicate code must be rejected by the database');
        } catch (QueryException $exception) {
            $this->assertInstanceOf(UniqueConstraintViolationException::class, $exception);
        }
        $migration->down();
        $this->assertFalse(Schema::hasColumn('pesanans', 'kode_pesanan'));
        $this->assertEquals($before, DB::table('pesanans')->orderBy('id')->get());
        $migration->up();
    }
}
