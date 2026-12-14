<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockOpnameCycle;
use App\Services\SimpleXlsxWriter;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class CycleScanExportController extends Controller
{
    public function __invoke(StockOpnameCycle $cycle, SimpleXlsxWriter $excel): BinaryFileResponse
    {
        // Export the actual scan events, not summary balances or overrides.
        // Use the saved ItemCode (including any disabled-item replacement).
        $erp = DB::table('scan_transactions as s')
            ->leftJoin('users as u', 'u.id', '=', 's.checker_id')
            ->where('s.cycle_id', $cycle->id)
            ->selectRaw('s.item_code AS item_code, s.physical_qty AS qty, u.name AS checker_name, s.location AS location, s.scanned_at AS scanned_at, s.id AS scan_id, 0 AS source_order');

        $nonSystem = DB::table('discovered_scan_transactions as s')
            ->join('stock_opname_discovered_items as i', function ($join) {
                $join->on('i.id', '=', 's.discovered_item_id')
                    ->on('i.cycle_id', '=', 's.cycle_id');
            })
            ->leftJoin('users as u', 'u.id', '=', 's.checker_id')
            ->where('s.cycle_id', $cycle->id)
            ->selectRaw('i.alias_code AS item_code, s.physical_qty AS qty, u.name AS checker_name, s.location AS location, s.scanned_at AS scanned_at, s.id AS scan_id, 1 AS source_order');

        $query = DB::query()->fromSub($erp->unionAll($nonSystem), 'scan_rows')
            ->orderBy('scanned_at')->orderBy('source_order')->orderBy('scan_id');

        $rows = (static function () use ($query): \Generator {
            $count = 0;
            foreach ($query->cursor() as $row) {
                if (++$count > 1048575) {
                    throw new RuntimeException('Jumlah detail scan melebihi kapasitas satu worksheet Excel.');
                }
                yield [
                    (string) $row->item_code, // Keep leading zeros and trailing dots.
                    (float) $row->qty,        // Numeric, ready to sum or pivot.
                    (string) ($row->checker_name ?? ''),
                    (string) ($row->location ?? ''),
                ];
            }
        })();

        $cycleNo = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $cycle->cycle_no) ?: (string) $cycle->id;
        $filename = $cycleNo.'-detail-scan-'.now()->format('Ymd-His').'.xlsx';
        $path = tempnam(sys_get_temp_dir(), 'opname_scan_');
        if ($path === false) {
            throw new RuntimeException('Tidak dapat membuat file sementara untuk export detail scan.');
        }

        try {
            $excel->export($path, 'Detail Scan', ['Kode Barang', 'Qty', 'Nama yang Scan', 'Lokasi'], $rows);
            clearstatcache(true, $path);

            return response()->download($path, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store',
            ])->deleteFileAfterSend(true);
        } catch (Throwable $e) {
            @unlink($path);
            throw $e;
        }
    }
}
