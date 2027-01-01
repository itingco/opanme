<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class RackLabel
{
    public const PREFIX = 'rak~';

    public static function parse(string $value): ?string
    {
        $value = trim($value);
        if (strncasecmp($value, self::PREFIX, 4) !== 0) {
            return null;
        }

        $name = trim(substr($value, 4));
        if ($name === '' || preg_match('/[\x00-\x1f~\x7f]/', $name)) {
            throw ValidationException::withMessages(['barcode' => 'Nama rak wajib diisi dan tidak boleh mengandung ~ atau karakter kontrol.']);
        }
        return $name;
    }

    public static function location(?string $input): string
    {
        return self::parse((string) $input) ?? trim((string) $input);
    }

    public static function requireLocation(string $location): void
    {
        if (trim($location) === '') {
            throw ValidationException::withMessages(['barcode' => 'Scan QR rak terlebih dahulu atau isi lokasi secara manual.']);
        }
    }

    public static function counts(\App\Models\ScanSession $session): array
    {
        $mine = $total = 0;
        foreach (['scan_transactions', 'discovered_scan_transactions'] as $table) {
            $query = \Illuminate\Support\Facades\DB::table($table)
                ->where('cycle_id', $session->cycle_id)
                ->where('warehouse_id', $session->warehouse_id)
                ->where('location', $session->location);
            $total += $query->count();
            $mine += $query->where('checker_id', $session->checker_id)->count();
        }
        return compact('mine', 'total');
    }

    public static function activate(\Illuminate\Database\Eloquent\Model $target, string $name): array
    {
        $target->location = $name;
        if ($target->isDirty('location') && !$target->save()) {
            throw ValidationException::withMessages(['barcode' => 'Lokasi belum tersimpan. Scan ulang QR rak.']);
        }
        return ['ok' => true, 'kind' => 'rack', 'location' => $name];
    }
}
