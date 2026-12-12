<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Live scan-only ERP lookup; never rewrites barcode masters or snapshots. */
class ScanItemCodeResolver
{
    public function __construct(private readonly ErpConnectionResolver $resolver) {}

    /** @return array{code:string,masters:array,remapped:bool}|null */
    public function resolve(array $databases, string $code): ?array
    {
        $code = strtoupper(trim($code));
        $databases = array_values(array_unique($databases));
        if ($databases === []) $this->fail('Database sumber cycle belum tersedia.');
        if ($code === '') return null;

        $active = [];
        $disabled = [];
        foreach ($databases as $database) {
            $item = $this->lookup($database, $code);
            if ($item === null) continue;
            if ($item['disabled'] === null) $this->fail("Status Disabled item {$code} tidak valid di {$database}.");
            if ($item['disabled'] === 0) $active[$database] = $item;
            else $disabled[$database] = $item;
        }
        if (!$disabled) return $active ? ['code' => $code, 'masters' => $active, 'remapped' => false] : null;

        // Only a known disabled original can trigger a single appended dot.
        if (str_ends_with($code, '.') && !$active) $this->fail("Item {$code} disabled di ERP. Hubungi admin.");
        $target = $code.'.';
        $replacements = [];
        $eligible = false;
        $inactiveTarget = false;
        if (!str_ends_with($code, '.')) {
            foreach ($databases as $database) {
                $item = $this->lookup($database, $target);
                if ($item === null) continue;
                if ($item['disabled'] !== 0) {
                    $inactiveTarget = true;
                    continue;
                }
                $replacements[$database] = $item;
                if (isset($disabled[$database])) $eligible = true;
            }
        }
        if ($active) {
            if ($eligible) $this->fail("Item {$code} dan {$target} sama-sama aktif pada sumber cycle yang berbeda. Scan kode barang yang benar atau hubungi admin.");
            return ['code' => $code, 'masters' => $active, 'remapped' => false];
        }
        if (!$eligible || $inactiveTarget) {
            $this->fail("Item {$code} disabled di ERP dan tidak memiliki pengganti aktif yang valid ({$target}) pada sumber cycle. Hubungi admin.");
        }
        return ['code' => $target, 'masters' => $replacements, 'remapped' => true];
    }

    /** Resolve smallest UOM and optional barcode UOM without borrowing old ratios. */
    public function units(array $resolved, ?string $mappedUom): array
    {
        $smallest = [];
        $levels = [];
        foreach ($resolved['masters'] as $database => $item) {
            if ($item['uom_code'] === '') $this->fail("Smallest UOM {$resolved['code']} tidak valid di {$database}.");
            $smallest[] = $item['uom_code'];
            if ($mappedUom !== null) {
                $matches = array_keys($item['uoms'], $mappedUom, true);
                if (count($matches) !== 1) $this->fail("UOM {$mappedUom} tidak ditemukan atau ambigu untuk {$resolved['code']} di {$database}.");
                $levels[] = (int) $matches[0];
            } else {
                $levels[] = $item['smallest_level'];
            }
        }
        if (count(array_unique($smallest)) !== 1) $this->fail("Smallest UOM {$resolved['code']} berbeda antar database.");
        return ['smallest' => $smallest[0], 'level' => $levels[0]];
    }

    protected function lookup(string $database, string $code): ?array
    {
        // No cache or NOLOCK: status must be checked again on preview and save.
        $rows = DB::connection($this->resolver->connectionName($database))
            ->table('IC_Items as I')
            ->leftJoin('IC_UOM as U1', 'U1.UOMID', '=', 'I.UOMID1')
            ->leftJoin('IC_UOM as U2', 'U2.UOMID', '=', 'I.UOMID2')
            ->leftJoin('IC_UOM as U3', 'U3.UOMID', '=', 'I.UOMID3')
            ->leftJoin('IC_UOM as U4', 'U4.UOMID', '=', 'I.UOMID4')
            ->whereRaw('UPPER(LTRIM(RTRIM(I.ItemCode))) = ?', [$code])
            ->orderBy('I.ItemID')->limit(2)->get([
                'I.ItemID', 'I.ItemCode', 'I.ItemName', 'I.Disabled',
                'I.UOMID1', 'I.UOMID2', 'I.UOMID3', 'I.UOMID4',
                'U1.UOMCode as UOMCode1', 'U2.UOMCode as UOMCode2',
                'U3.UOMCode as UOMCode3', 'U4.UOMCode as UOMCode4',
            ])->all();
        if (count($rows) > 1) $this->fail("Item {$code} ambigu pada master ERP {$database}. Hubungi admin.");
        if (!$rows) return null;
        $row = $rows[0];
        $uoms = [];
        $smallestLevel = 0;
        $smallest = '';
        for ($level = 1; $level <= 4; $level++) {
            if (!(int) ($row->{'UOMID'.$level} ?? 0)) continue;
            $unit = strtoupper(trim((string) ($row->{'UOMCode'.$level} ?? '')));
            if ($unit !== '') $uoms[$level] = $unit;
            // The last populated ID is smallest; do not skip a broken UOM join.
            $smallestLevel = $level;
            $smallest = $unit;
        }
        return [
            'item_id' => (int) $row->ItemID,
            'item_code' => trim((string) $row->ItemCode),
            'item_name' => (string) $row->ItemName,
            'disabled' => $row->Disabled === null ? null : (int) $row->Disabled,
            'uom_code' => $smallest,
            'smallest_level' => $smallestLevel,
            'uoms' => $uoms,
        ];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['barcode' => $message]);
    }
}
