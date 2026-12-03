<?php

namespace App\Label\Repositories;

use App\Label\Data\ItemData;
use Illuminate\Support\Facades\DB;
use DomainException;

final class SqlServerItemRepository
{
    public function findByCode(string $itemCode): ?ItemData
    {
        $rows = DB::connection('erp_smi')
            ->table('IC_Items')
            ->select(['ItemCode', 'ItemName'])
            ->where('ItemCode', trim($itemCode))
            ->where('Disabled', 0)
            ->limit(2)
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        // Never choose an arbitrary ERP item when multiple active rows share a code.
        if ($rows->count() > 1) {
            throw new DomainException('Kode barang memiliki lebih dari satu data aktif di AS_SMI. Hubungi admin untuk memperbaiki master barang.');
        }

        $row = $rows->first();

        return new ItemData(
            code: trim((string) $row->ItemCode),
            name: trim((string) $row->ItemName),
        );
    }

    public function search(string $term, int $limit = 10): array
    {
        $term = trim($term);
        $limit = max(1, min($limit, 25));

        if ($term === '') {
            return [];
        }

        return DB::connection('erp_smi')
            ->table('IC_Items')
            ->select(['ItemCode', 'ItemName'])
            ->where('Disabled', 0)
            ->where(function ($query) use ($term): void {
                $query->where('ItemCode', 'like', "%{$term}%")
                    ->orWhere('ItemName', 'like', "%{$term}%");
            })
            ->orderByRaw('CASE WHEN ItemCode = ? THEN 0 WHEN ItemCode LIKE ? THEN 1 ELSE 2 END', [
                $term,
                $term.'%',
            ])
            ->orderBy('ItemCode')
            ->limit($limit)
            ->get()
            ->map(static fn ($row): ItemData => new ItemData(
                code: trim((string) $row->ItemCode),
                name: trim((string) $row->ItemName),
            ))
            ->all();
    }
}
