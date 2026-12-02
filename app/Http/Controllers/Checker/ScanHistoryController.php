<?php

namespace App\Http\Controllers\Checker;

use App\Http\Controllers\Controller;
use App\Models\StockOpnameCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ScanHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $checkerId = (int) $request->user()->id;
        $data = $request->validate(['cycle_id' => ['nullable', 'integer', 'min:1']]);
        $cycles = StockOpnameCycle::query()
            ->where(function ($query) use ($checkerId) {
                $query->whereIn('id', DB::table('checker_assignments')->where('checker_id', $checkerId)->select('cycle_id'))
                    ->orWhereIn('id', DB::table('scan_sessions')->where('checker_id', $checkerId)->select('cycle_id'));
            })
            ->orderByDesc('id')->get(['id', 'cycle_no', 'source_database', 'status', 'cutoff_date', 'started_at']);

        $cycle = isset($data['cycle_id'])
            ? $cycles->firstWhere('id', (int) $data['cycle_id'])
            : $cycles->first();
        abort_if(isset($data['cycle_id']) && ! $cycle, 404);

        $scans = null;
        if ($cycle) {
            $system = DB::table('scan_transactions as s')
                ->join('cycle_warehouses as w', 'w.id', '=', 's.warehouse_id')
                ->where('s.cycle_id', $cycle->id)->where('s.checker_id', $checkerId)
                ->select('s.id', 's.warehouse_id', 'w.warehouse_code', 's.location', 's.alias_code', 's.item_code', 's.item_name', 's.uom_code', 's.scanned_at')
                ->selectRaw("'system' as scan_type, s.physical_qty * 1.0 / NULLIF(s.ratio_used, 0) as input_qty");

            $discovered = DB::table('discovered_scan_transactions as s')
                ->join('cycle_warehouses as w', 'w.id', '=', 's.warehouse_id')
                ->join('stock_opname_discovered_items as i', 'i.id', '=', 's.discovered_item_id')
                ->where('s.cycle_id', $cycle->id)->where('s.checker_id', $checkerId)
                ->select('s.id', 's.warehouse_id', 'w.warehouse_code', 's.location', 'i.alias_code', 'i.alias_code as item_code', 'i.item_name', 's.input_uom_code as uom_code', 's.scanned_at')
                ->selectRaw("'non-system' as scan_type, s.input_qty as input_qty");

            $scans = DB::query()->fromSub($system->unionAll($discovered), 'history')
                ->orderByDesc('scanned_at')->orderByDesc('id')->orderBy('scan_type')
                ->paginate(20)->withQueryString();

            $systemScans = $scans->getCollection()->where('scan_type', 'system');
            $evidence = $this->evidence($systemScans->pluck('id')->all(), (int) $cycle->id, $checkerId);
            foreach ($scans as $scan) {
                $scan->has_photo = $scan->scan_type === 'system'
                    && isset($evidence[$scan->id][$scan->warehouse_id]);
            }
        }

        $historyPrefix = $request->routeIs('warehouse.legacy.*') ? 'warehouse.legacy.history.' : 'checker.history.';
        return view('checker.history', compact('cycles', 'cycle', 'scans', 'historyPrefix'));
    }

    public function photo(Request $request, StockOpnameCycle $cycle, int $scanId): BinaryFileResponse
    {
        $checkerId = (int) $request->user()->id;
        $scan = DB::table('scan_transactions')->where('id', $scanId)
            ->where('cycle_id', $cycle->id)->where('checker_id', $checkerId)
            ->first(['id', 'warehouse_id']);
        abort_unless($scan, 404);

        $evidence = $this->evidence([$scanId], (int) $cycle->id, $checkerId);
        $path = $evidence[$scanId][$scan->warehouse_id] ?? null;
        abort_unless($path, 404);
        $absolute = Storage::disk('local')->path($path);
        $mime = @mime_content_type($absolute);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response()->file($absolute, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    /** Read both evidence formats; prefer the current format, fall back to old evidence. */
    private function evidence(array $scanIds, int $cycleId, int $checkerId): array
    {
        if ($scanIds === []) {
            return [];
        }

        $result = [];
        foreach (['opname_manual_scan_photos' => 'photo_path', 'stock_opname_manual_photo_evidence' => 'file_path'] as $table => $column) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $rows = DB::table($table)->where('cycle_id', $cycleId)->where('checker_id', $checkerId)
                ->whereIn('scan_transaction_id', $scanIds)->get(['scan_transaction_id', 'warehouse_id', $column.' as path']);
            foreach ($rows as $row) {
                $path = (string) $row->path;
                if (isset($result[$row->scan_transaction_id][$row->warehouse_id])) {
                    continue;
                }
                if (str_starts_with($path, 'opname/manual-photos/'.$cycleId.'/')
                    && ! str_contains($path, '..') && ! str_contains($path, '\\')
                    && Storage::disk('local')->exists($path)) {
                    $result[$row->scan_transaction_id][$row->warehouse_id] = $path;
                }
            }
        }
        return $result;
    }
}
