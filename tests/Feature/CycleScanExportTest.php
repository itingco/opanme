<?php

namespace Tests\Feature;

use App\Models\StockOpnameCycle;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CycleScanExportTest extends TestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        if (! extension_loaded('pdo_sqlite')) {
            throw new \RuntimeException('Aktifkan pdo_sqlite pada PHP CLI untuk menjalankan test ini.');
        }
        $sqlite = ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true];
        $app['config']->set('database.connections', array_fill_keys(['sqlite', 'apphub', 'erp_ingco', 'erp_smi'], $sqlite));
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('session.driver', 'array');
        $app['config']->set('session.connection', null);
        $app['config']->set('cache.default', 'array');
        foreach (array_keys($app['db']->getConnections()) as $name) {
            $app['db']->purge($name);
        }
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach ([
            '2026_08_29_000001_create_users_table.php',
            '2026_08_29_000003_create_stock_opname_tables.php',
            '2026_09_02_000007_create_discovered_stock_opname_tables.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
    }

    public function test_export_contains_each_scan_and_excludes_other_cycles(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $checker = User::factory()->create(['role' => User::ROLE_CHECKER, 'name' => 'Checker A']);
        $other = User::factory()->create(['role' => User::ROLE_CHECKER, 'name' => 'Checker B']);
        $cycle = StockOpnameCycle::factory()->create(['created_by' => $admin->id, 'status' => StockOpnameCycle::STATUS_OPEN]);
        $otherCycle = StockOpnameCycle::factory()->create(['created_by' => $admin->id]);
        $first = $this->scanContext($cycle, $checker, 'RAK A1');
        $second = $this->scanContext($cycle, $other, 'RAK B2');
        $unrelated = $this->scanContext($otherCycle, $checker, 'OTHER-CYCLE-LOCATION');
        $this->erpScan($first, '00017.', 10.5, '2026-12-01 10:00:00');
        $this->erpScan($first, '00017.', 2, '2026-12-01 10:00:01');
        $this->erpScan($unrelated, 'OTHER-CYCLE-ITEM', 9, '2026-12-01 10:00:02');
        $itemId = DB::table('stock_opname_discovered_items')->insertGetId([
            'cycle_id' => $cycle->id, 'alias_code' => '00025', 'item_name' => 'Non-system item',
            'created_by' => $other->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('discovered_scan_transactions')->insert($second + [
            'discovered_item_id' => $itemId, 'input_qty' => 3, 'input_uom_code' => 'PCS',
            'smallest_uom_code' => 'PCS', 'ratio_used' => 1, 'physical_qty' => 3,
            'scanned_at' => '2026-12-01 10:00:03',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.cycles.scan-detail.export', $cycle));
        $response->assertOk()->assertDownload();
        $path = $response->baseResponse->getFile()->getPathname();
        try {
            // Existing SimpleXlsxWriter stores the worksheet uncompressed in ZIP.
            // Verify actual worksheet cell types without requiring ext-zip.
            $xlsx = file_get_contents($path);
            $this->assertStringStartsWith("PK\x03\x04", $xlsx);
            foreach (['Kode Barang', 'Qty', 'Nama yang Scan', 'Lokasi', 'Checker A', 'Checker B', 'RAK A1', 'RAK B2'] as $text) {
                $this->assertStringContainsString($text, $xlsx);
            }
            $this->assertSame(2, substr_count($xlsx, '>00017.</t>'));
            $this->assertStringContainsString('>00025</t>', $xlsx);
            $this->assertStringContainsString('<c r="B2" s="0"><v>10.5</v></c>', $xlsx);
            $this->assertStringContainsString('<c r="B3" s="0"><v>2</v></c>', $xlsx);
            $this->assertStringContainsString('<c r="B4" s="0"><v>3</v></c>', $xlsx);
            $this->assertStringNotContainsString('OTHER-CYCLE-ITEM', $xlsx);
            $this->assertStringNotContainsString('OTHER-CYCLE-LOCATION', $xlsx);
            $this->assertStringContainsString('<autoFilter ref="A1:D4"/>', $xlsx);
        } finally {
            @unlink($path);
        }
    }

    public function test_checker_cannot_download_admin_export(): void
    {
        $checker = User::factory()->create(['role' => User::ROLE_CHECKER]);
        $cycle = StockOpnameCycle::factory()->create(['created_by' => $checker->id]);
        $this->actingAs($checker)->get(route('admin.cycles.scan-detail.export', $cycle))->assertForbidden();
    }

    private function scanContext(StockOpnameCycle $cycle, User $checker, string $location): array
    {
        $warehouse = \App\Models\CycleWarehouse::factory()->create(['cycle_id' => $cycle->id]);
        $sessionId = DB::table('scan_sessions')->insertGetId([
            'cycle_id' => $cycle->id, 'warehouse_id' => $warehouse->id,
            'checker_id' => $checker->id, 'location' => $location, 'started_at' => now(),
        ]);
        return ['cycle_id' => $cycle->id, 'warehouse_id' => $warehouse->id,
            'scan_session_id' => $sessionId, 'checker_id' => $checker->id, 'location' => $location];
    }

    private function erpScan(array $context, string $code, float $qty, string $at): void
    {
        DB::table('scan_transactions')->insert($context + [
            'alias_code' => $code, 'item_id' => 20, 'item_code' => $code,
            'item_name' => 'ERP item', 'uom_level' => 1, 'uom_code' => 'PCS',
            'ratio_used' => 1, 'physical_qty' => $qty, 'scanned_at' => $at,
        ]);
    }
}
