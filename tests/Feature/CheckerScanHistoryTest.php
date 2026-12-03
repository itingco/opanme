<?php

namespace Tests\Feature;

use App\Models\CycleWarehouse;
use App\Models\DiscoveredScanTransaction;
use App\Models\StockOpnameDiscoveredItem;
use App\Models\ScanSession;
use App\Models\ScanTransaction;
use App\Models\StockOpnameCycle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckerScanHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_is_cycle_scoped_and_photos_are_private(): void
    {
        Storage::fake('local');
        $checker = User::factory()->create(['role' => User::ROLE_CHECKER]);
        $other = User::factory()->create(['role' => User::ROLE_CHECKER]);
        $cycle = StockOpnameCycle::factory()->create(['status' => StockOpnameCycle::STATUS_CLOSED]);
        $otherCycle = StockOpnameCycle::factory()->create(['status' => StockOpnameCycle::STATUS_CLOSED]);
        $mine = $this->recordScan($checker, $cycle, 'MY-ITEM-001');
        $theirs = $this->recordScan($other, $cycle, 'OTHER-PRIVATE-002');
        $old = $this->recordScan($checker, $otherCycle, 'MY-OTHER-CYCLE-003');

        foreach ([$mine, $theirs, $old] as $scan) {
            $path = 'opname/manual-photos/'.$scan->cycle_id.'/'.$scan->id.'.png';
            Storage::disk('local')->put($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a4WQAAAAASUVORK5CYII='));
            $legacy = $scan->id === $old->id;
            DB::table($legacy ? 'stock_opname_manual_photo_evidence' : 'opname_manual_scan_photos')->insert([
                'scan_transaction_id' => $scan->id, 'cycle_id' => $scan->cycle_id,
                'warehouse_id' => $scan->warehouse_id, 'checker_id' => $scan->checker_id,
                ($legacy ? 'file_path' : 'photo_path') => $path, 'created_at' => now(),
            ]);
        }

        $this->actingAs($checker)->get(route('checker.history.index', ['cycle_id' => $cycle->id]))
            ->assertOk()->assertSee('MY-ITEM-001')->assertDontSee('OTHER-PRIVATE-002')->assertDontSee('MY-OTHER-CYCLE-003')
            ->assertSee(route('checker.history.photo', [$cycle, $mine->id]));
        $this->get(route('checker.history.photo', [$cycle, $mine->id]))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('checker.history.photo', [$cycle, $theirs->id]))->assertNotFound();
        $this->get(route('checker.history.photo', [$otherCycle, $mine->id]))->assertNotFound();
        $this->get(route('checker.history.index', ['cycle_id' => $otherCycle->id]))->assertOk()->assertSee('MY-OTHER-CYCLE-003')->assertDontSee('MY-ITEM-001');
        $this->get(route('checker.history.photo', [$otherCycle, $old->id]))->assertOk();
    }

    public function test_warehouse_history_and_rack_counters_have_distinct_scope(): void
    {
        $checker = User::factory()->create(['role' => User::ROLE_CHECKER_GUDANG]);
        $other = User::factory()->create(['role' => User::ROLE_CHECKER_GUDANG]);
        $cycle = StockOpnameCycle::factory()->create(['status' => StockOpnameCycle::STATUS_OPEN]);
        $warehouse = CycleWarehouse::factory()->create(['cycle_id' => $cycle->id]);
        $mine = $this->recordScan($checker, $cycle, 'MINE-RACK', $warehouse);
        $otherScan = $this->recordScan($other, $cycle, 'OTHER-RACK', $warehouse);
        $this->recordScan($checker, $cycle, 'MINE-ANOTHER-RACK', $warehouse, 'RAK B-01');
        $session = ScanSession::findOrFail($mine->scan_session_id);
        $otherSession = ScanSession::findOrFail($otherScan->scan_session_id);
        foreach ([[$checker, $session, 'MINE-NON-SYSTEM'], [$other, $otherSession, 'OTHER-NON-SYSTEM']] as [$owner, $scanSession, $code]) {
            $item = StockOpnameDiscoveredItem::create([
                'cycle_id' => $cycle->id, 'alias_code' => $code, 'item_name' => $code,
                'default_uom_code' => 'PCS', 'smallest_uom_code' => 'PCS',
                'default_ratio_to_smallest' => 1, 'created_by' => $owner->id,
            ]);
            DiscoveredScanTransaction::create([
                'cycle_id' => $cycle->id, 'discovered_item_id' => $item->id,
                'scan_session_id' => $scanSession->id, 'warehouse_id' => $warehouse->id,
                'checker_id' => $owner->id, 'location' => $scanSession->location,
                'input_qty' => 1, 'input_uom_code' => 'PCS', 'smallest_uom_code' => 'PCS',
                'ratio_used' => 1, 'physical_qty' => 1, 'scanned_at' => now(),
            ]);
        }
        $this->actingAs($checker)->get(route('warehouse.legacy.history.index', [
            'cycle_id' => $cycle->id, 'checker_id' => $other->id,
        ]))->assertOk()->assertSee('MINE-RACK')->assertSee('MINE-ANOTHER-RACK')
            ->assertSee('MINE-NON-SYSTEM')->assertDontSee('OTHER-RACK')->assertDontSee('OTHER-NON-SYSTEM');
        $this->get(route('warehouse.legacy.history.photo', [$cycle, $otherScan->id]))->assertNotFound();

        $html = view('checker.partials_mobile_scan_stats', compact('session'))->render();
        $this->assertStringContainsString('id="checker-rack-count">2</strong>', $html);
        $this->assertStringContainsString('id="checker-rack-total-count">4</strong>', $html);
        $this->assertStringNotContainsString('checker-last-item', $html);
        $this->assertStringNotContainsString('OTHER-RACK', $html);
    }

    private function recordScan(User $checker, StockOpnameCycle $cycle, string $code, ?CycleWarehouse $warehouse = null, string $location = 'RAK A-01'): ScanTransaction
    {
        $warehouse ??= CycleWarehouse::factory()->create(['cycle_id' => $cycle->id]);
        $session = ScanSession::create([
            'cycle_id' => $cycle->id, 'warehouse_id' => $warehouse->id, 'checker_id' => $checker->id,
            'location' => $location, 'started_at' => now()->subHour(), 'ended_at' => now(),
        ]);
        return ScanTransaction::create([
            'cycle_id' => $cycle->id, 'warehouse_id' => $warehouse->id, 'checker_id' => $checker->id,
            'scan_session_id' => $session->id, 'location' => $session->location, 'alias_code' => $code,
            'item_id' => 100, 'item_code' => $code, 'item_name' => $code, 'uom_level' => 1,
            'uom_code' => 'BOX', 'ratio_used' => 10, 'physical_qty' => 25, 'scanned_at' => now(),
        ]);
    }
}
