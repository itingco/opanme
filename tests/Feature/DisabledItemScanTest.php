<?php

namespace Tests\Feature;

use App\Models\CheckerAssignment;
use App\Models\CycleWarehouse;
use App\Models\ItemBarcode;
use App\Models\ScanSession;
use App\Models\StockOpnameCycle;
use App\Models\StockSnapshot;
use App\Models\UomRatio;
use App\Models\User;
use App\Services\ScanItemCodeResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DisabledItemScanTest extends TestCase
{
    /** All database connections in this test are isolated before any setup runs. */
    public function createApplication()
    {
        $app = parent::createApplication();
        if (! extension_loaded('pdo_sqlite')) {
            throw new \RuntimeException('Aktifkan extension pdo_sqlite pada PHP CLI sebelum menjalankan test ini.');
        }

        $sqlite = [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ];
        // Replace the connection list (not just its default) so this test cannot
        // accidentally write to the real PostgreSQL, ERP or DB_AppHub databases.
        $app['config']->set('database.connections', array_fill_keys(
            ['sqlite', 'apphub', 'erp_ingco', 'erp_smi'], $sqlite
        ));
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('session.driver', 'array');
        $app['config']->set('session.connection', null);
        $app['config']->set('queue.default', 'sync');
        $app['config']->set('mail.default', 'array');
        foreach (array_keys($app['db']->getConnections()) as $name) {
            $app['db']->purge($name);
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        // Fresh in-memory databases for each test. Use the actual application
        // migrations needed by this workflow, without running unrelated migrations.
        foreach (['sqlite', 'apphub', 'erp_ingco', 'erp_smi'] as $name) {
            $this->assertSame('sqlite', DB::connection($name)->getDriverName());
            $this->assertSame(':memory:', DB::connection($name)->getDatabaseName());
        }
        foreach ([
            '2026_08_29_000001_create_users_table.php',
            '2026_08_29_000003_create_stock_opname_tables.php',
            '2026_09_02_000007_create_discovered_stock_opname_tables.php',
            '2026_11_24_180000_create_combined_opname_tables.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }

        // ItemBarcode and UomRatio use DB_AppHub, not the primary database.
        $hub = DB::connection('apphub');
        $hub->statement('CREATE TABLE ItemBarcode (id INTEGER PRIMARY KEY AUTOINCREMENT, ItemCode VARCHAR(100) NOT NULL, Barcode VARCHAR(150) NOT NULL UNIQUE, UOM VARCHAR(50) NOT NULL)');
        $hub->statement('CREATE TABLE ItemRatio (id INTEGER PRIMARY KEY AUTOINCREMENT, ItemCode VARCHAR(100) NOT NULL, UOM VARCHAR(50) NOT NULL, Ratio DECIMAL(28,4) NOT NULL, UNIQUE (ItemCode, UOM))');

        foreach (['erp_ingco', 'erp_smi'] as $name) {
            $db = DB::connection($name);
            $db->statement('CREATE TABLE IC_UOM (UOMID INTEGER PRIMARY KEY, UOMCode VARCHAR(20))');
            $db->statement('CREATE TABLE IC_Items (ItemID INTEGER PRIMARY KEY, ItemCode VARCHAR(100), ItemName VARCHAR(100), UOMID1 INTEGER, UOMID2 INTEGER, UOMID3 INTEGER, UOMID4 INTEGER, Disabled INTEGER)');
            $db->statement("INSERT INTO IC_UOM VALUES (1, 'PCS'), (2, 'BOX')");
        }
        DB::connection('erp_smi')->statement("INSERT INTO IC_Items VALUES
            (10,'00017','Disabled item',2,1,0,0,1),
            (20,'00017.','Active replacement',2,1,0,0,0),
            (30,'ACTIVE','Active item',1,0,0,0,0),
            (40,'ACTIVE.','Other active item',1,0,0,0,0),
            (50,'NO-DOT','Disabled only',1,0,0,0,1),
            (60,'BAD','Disabled original',1,0,0,0,1),
            (70,'BAD.','Disabled replacement',1,0,0,0,1),
            (80,'ORPHAN.','Only dotted exists',1,0,0,0,0)");
    }

    public function test_preview_and_save_use_active_replacement_not_disabled_snapshot(): void
    {
        [$checker, $cycle, $warehouse, $session] = $this->openOpnameSession();
        foreach ([[10, '00017', 'Disabled item'], [20, '00017.', 'Active replacement']] as [$id, $code, $name]) {
            StockSnapshot::create([
                'cycle_id' => $cycle->id, 'warehouse_id' => $warehouse->id,
                'erp_warehouse_id' => $warehouse->erp_warehouse_id, 'warehouse_code' => $warehouse->warehouse_code,
                'item_id' => $id, 'item_code' => $code, 'item_name' => $name,
                'opening_system_qty' => 20, 'opening_snapshot_at' => now(),
            ]);
        }
        $this->actingAs($checker)->getJson(route('checker.camera-barcode.lookup', $session).'?barcode=00017%7E5')
            ->assertOk()->assertJsonPath('item_code', '00017.')
            ->assertJsonPath('remapped', true)->assertJsonPath('qty', 5);
        $this->assertDatabaseCount('scan_transactions', 0);
        $this->postJson(route('checker.scan.store', $session), ['barcode' => '00017~5'])
            ->assertOk()->assertJsonPath('item_code', '00017.');
        $this->assertDatabaseHas('scan_transactions', [
            'cycle_id' => $cycle->id, 'alias_code' => '00017~5', 'item_id' => 20,
            'item_code' => '00017.', 'physical_qty' => 5,
        ]);
        $this->assertDatabaseMissing('scan_transactions', ['cycle_id' => $cycle->id, 'item_id' => 10]);
    }

    public function test_plain_label_and_barcode_master_use_replacement_and_its_ratio(): void
    {
        [$checker, $cycle, , $session] = $this->openOpnameSession();
        ItemBarcode::create(['item_code' => '00017', 'barcode' => 'BARCODE-OLD', 'uom_code' => 'BOX']);
        UomRatio::create(['item_code' => '00017', 'uom_code' => 'BOX', 'ratio' => 99]);
        UomRatio::create(['item_code' => '00017.', 'uom_code' => 'BOX', 'ratio' => 12]);
        $this->actingAs($checker)->postJson(route('checker.scan.store', $session), ['barcode' => '00017'])
            ->assertOk()->assertJsonPath('item_code', '00017.');
        $this->postJson(route('checker.scan.store', $session), ['barcode' => 'BARCODE-OLD', 'qty' => 2])
            ->assertOk()->assertJsonPath('item_code', '00017.');
        $this->assertDatabaseHas('scan_transactions', [
            'cycle_id' => $cycle->id, 'alias_code' => 'BARCODE-OLD', 'item_id' => 20,
            'ratio_used' => 12, 'physical_qty' => 24,
        ]);
        $this->assertDatabaseHas('ItemBarcode', ['Barcode' => 'BARCODE-OLD', 'ItemCode' => '00017'], 'apphub');
    }

    public function test_invalid_replacement_is_rejected_and_status_is_rechecked_on_save(): void
    {
        [$checker, , , $session] = $this->openOpnameSession();
        $this->actingAs($checker)->getJson(route('checker.camera-barcode.lookup', $session).'?barcode=00017')
            ->assertOk()->assertJsonPath('item_code', '00017.');
        DB::connection('erp_smi')->table('IC_Items')->where('ItemID', 20)->update(['Disabled' => 1]);
        foreach (['00017', 'NO-DOT', 'BAD', 'BAD.'] as $code) {
            $this->postJson(route('checker.scan.store', $session), ['barcode' => $code])
                ->assertUnprocessable()->assertJsonValidationErrors('barcode');
        }
        $this->assertDatabaseCount('scan_transactions', 0);
    }

    public function test_active_code_is_not_changed_and_missing_original_does_not_trigger_dot(): void
    {
        $resolver = app(ScanItemCodeResolver::class);
        $this->assertSame('ACTIVE', $resolver->resolve(['AS_SMI'], 'ACTIVE')['code']);
        $this->assertNull($resolver->resolve(['AS_SMI'], 'ORPHAN'));
        $this->assertSame('00017.', $resolver->resolve(['AS_SMI'], '00017.')['code']);
    }

    public function test_conflicting_combined_sources_are_not_silently_remapped(): void
    {
        DB::connection('erp_ingco')->statement("INSERT INTO IC_Items VALUES (100,'00017','Active other source',1,0,0,0,0)");
        $this->expectException(ValidationException::class);
        app(ScanItemCodeResolver::class)->resolve(['AS_SMI', 'AS_INGCO'], '00017');
    }

    private function openOpnameSession(): array
    {
        $checker = User::factory()->create(['role' => User::ROLE_CHECKER]);
        $cycle = StockOpnameCycle::factory()->create(['status' => StockOpnameCycle::STATUS_OPEN, 'source_database' => 'AS_SMI']);
        $warehouse = CycleWarehouse::factory()->create(['cycle_id' => $cycle->id]);
        CheckerAssignment::create(['cycle_id' => $cycle->id, 'warehouse_id' => $warehouse->id, 'checker_id' => $checker->id, 'assigned_by' => $checker->id]);
        $session = ScanSession::create(['cycle_id' => $cycle->id, 'warehouse_id' => $warehouse->id, 'checker_id' => $checker->id, 'location' => 'RAK A1', 'started_at' => now()]);
        return [$checker, $cycle, $warehouse, $session];
    }
}
