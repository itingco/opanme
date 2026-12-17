<?php

namespace App\Http\Controllers\Admin;

use App\Models\StockOpnameCycle;
use App\Services\CycleSummaryService;
use App\Services\CycleVariancePdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CycleVariancePdfController
{
    private const LABELS = [
        'all' => 'Selisih dan belum diperiksa',
        'checked' => 'Kurang dan lebih',
        'less' => 'Kurang',
        'more' => 'Lebih',
        'pending' => 'Belum diperiksa',
    ];

    private const SORTS = [
        'largest' => 'Selisih terbesar dulu',
        'smallest' => 'Selisih terkecil dulu',
        'sku' => 'Kode SKU A-Z',
    ];

    public function __invoke(Request $request, StockOpnameCycle $cycle, CycleSummaryService $summary, CycleVariancePdf $pdf)
    {
        $args = $request->validate([
            'warehouse_id' => 'nullable|integer|min:1',
            'search' => 'nullable|string|max:255',
            'sort' => 'nullable|string|in:largest,smallest,sku',
            'status' => 'nullable|string|in:all,checked,less,more,pending',
        ]);
        $warehouse = isset($args['warehouse_id']) ? $cycle->warehouses()->findOrFail($args['warehouse_id']) : null;
        $status = $args['status'] ?? 'all';
        $search = trim($args['search'] ?? '');
        $sort = $status === 'pending' ? 'sku' : ($args['sort'] ?? 'largest');
        $scope = ($warehouse?->warehouse_code ?? 'Semua gudang').'   /   '.self::LABELS[$status].'   /   '.self::SORTS[$sort]
            .($search !== '' ? '   /   Cari: '.$search : '');

        DB::transaction(function () use ($cycle, $summary, $pdf, $warehouse, $status, $search, $scope, $sort) {
            // Keep the totals and history consistent even while the cycle is open.
            if (DB::getDriverName() === 'pgsql' && DB::transactionLevel() === 1) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }
            $cycle->refresh();
            $pdf->start($cycle, $scope);
            $query = $summary->resultQuery($cycle, $warehouse?->id, match ($status) {
                'all' => 'all',
                'pending' => 'unscanned',
                default => 'scanned_variance',
            });
            $query->whereRaw('ABS(summary_rows.variance) > 0.00005');
            if ($status === 'less' || $status === 'more') {
                $query->where('summary_rows.variance', $status === 'less' ? '<' : '>', 0);
            }
            if ($search !== '') {
                $query->where(fn ($q) => $q->where('summary_rows.item_code', 'like', "%$search%")
                    ->orWhere('summary_rows.item_name', 'like', "%$search%"));
            }

            // Group before streaming so ranks span warehouses and batch boundaries.
            $pending = 'summary_rows.scan_count = 0 AND summary_rows.override_qty IS NULL';
            $query->reorder()->orderByRaw(
                "CASE WHEN $pending THEN 2 WHEN summary_rows.variance < 0 THEN 0 ELSE 1 END"
            );
            if ($sort !== 'sku') {
                $direction = $sort === 'smallest' ? 'ASC' : 'DESC';
                $query->orderByRaw("CASE WHEN $pending THEN 0 ELSE ABS(summary_rows.variance) END $direction");
            }
            $query->orderBy('item_code')->orderBy('warehouse_id')->orderBy('row_key')
                ->cursor()->chunk(150)->each(function ($batch) use ($cycle, $pdf) {
                    $history = [];
                    foreach (['ERP' => 'item_id', 'NON_SYSTEM' => 'discovered_item_id'] as $type => $key) {
                        $items = $batch->where('row_type', $type)->filter(fn ($r) => $r->scan_count > 0)->collect();
                        if ($items->isEmpty()) {
                            continue;
                        }
                        $table = $type === 'ERP' ? 'scan_transactions' : 'discovered_scan_transactions';
                        $scans = DB::table($table.' as s')->leftJoin('users as u', 'u.id', '=', 's.checker_id')
                            ->select('s.*', 'u.name as checker_name')->where('s.cycle_id', $cycle->id)
                            ->whereIn('s.warehouse_id', $items->pluck('warehouse_id')->unique()->all())
                            ->whereIn('s.'.$key, $items->pluck($key)->unique()->all())
                            ->orderBy('s.scanned_at')->orderBy('s.id');
                        if ($type === 'ERP') {
                            $scans->selectSub(DB::table('stock_opname_manual_photo_evidence as e')
                                ->selectRaw('1')->whereColumn('e.cycle_id', 's.cycle_id')
                                ->whereColumn('e.scan_transaction_id', 's.id')->limit(1), 'has_photo');
                        }
                        foreach ($scans->cursor() as $scan) {
                            if (!empty($scan->has_photo)) {
                                $scan->photo_url = route('admin.cycles.manual-photo', [$cycle, $scan->id]);
                            }
                            $history[$scan->warehouse_id][$type.':'.$scan->$key][] = $scan;
                        }
                    }
                    foreach ($batch as $row) {
                        $scans = $history[$row->warehouse_id][$row->row_key] ?? [];
                        $pdf->item($row, $scans);
                    }
                });
        });

        $filename = 'Selisih-'.preg_replace('/[^A-Za-z0-9_-]/', '-', $cycle->cycle_no).'-'.now()->format('Ymd-His').'.pdf';
        return response($pdf->finish(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
