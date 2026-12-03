<?php

namespace App\Http\Controllers\Label;

use App\Http\Controllers\Controller;
use App\Label\Repositories\SqlServerItemRepository;
use App\Models\ItemBarcode;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class ItemLookupController extends Controller
{
    public function __construct(private readonly SqlServerItemRepository $items) {}

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'item_code' => ['nullable', 'string', 'max:100'],
        ]);

        // Dipanggil setelah user memilih barang. Validasi ulang di master SMI
        // sebelum membaca barcode dari DB_AppHub.
        if (filled($data['item_code'] ?? null)) {
            $code = trim($data['item_code']);
            try {
                $item = $this->items->findByCode($code);
            } catch (DomainException $e) {
                return response()->json(['message' => $e->getMessage(), 'barcodes' => []], 422);
            } catch (Throwable $e) {
                report($e);
                return response()->json(['message' => 'Gagal membaca master barang AS_SMI.', 'barcodes' => []], 503);
            }

            if ($item === null) {
                return response()->json(['message' => 'Kode barang tidak ditemukan atau sudah nonaktif di AS_SMI.', 'barcodes' => []], 422);
            }

            try {
                $rows = ItemBarcode::forItemCode($item->code);

                return response()->json(['barcodes' => $rows->map(static fn ($row): array => [
                    'id' => (int) $row->id,
                    'barcode' => trim((string) $row->barcode),
                    'uom' => trim((string) $row->uom_code),
                ])->values()->all()]);
            } catch (Throwable $e) {
                report($e);
                return response()->json(['message' => 'Gagal membaca master barcode DB_AppHub.'], 503);
            }
        }

        $term = trim((string) ($data['q'] ?? ''));
        if ($term === '') return response()->json(['data' => []]);

        try {
            $items = $this->items->search($term, 10);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['message' => 'Koneksi ke database barang gagal.', 'data' => []], 503);
        }

        return response()->json(['data' => array_map(static fn ($item): array => $item->toArray(), $items)]);
    }
}
