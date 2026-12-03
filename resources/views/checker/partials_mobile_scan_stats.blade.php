@php
    // Only the current checker's own transaction counts, never system stock/variance.
    $statsTotal = 0;
    $statsRack = 0;
    $statsLast = null;
    foreach (['scan_transactions', 'discovered_scan_transactions'] as $statsTable) {
        $statsBase = \Illuminate\Support\Facades\DB::table($statsTable.' as s')
            ->where('s.cycle_id', $session->cycle_id)->where('s.checker_id', auth()->id());
        $statsTotal += (clone $statsBase)->count();
        $statsRack += (clone $statsBase)->where('s.warehouse_id', $session->warehouse_id)->where('s.location', $session->location)->count();
        if ($statsTable === 'scan_transactions') {
            $statsBase->select('s.item_code', 's.item_name', 's.uom_code', 's.location', 's.scanned_at')
                ->selectRaw('s.physical_qty * 1.0 / NULLIF(s.ratio_used, 0) as qty');
        } else {
            $statsBase->join('stock_opname_discovered_items as i', 'i.id', '=', 's.discovered_item_id')
                ->select('i.alias_code as item_code', 'i.item_name', 's.input_uom_code as uom_code', 's.location', 's.scanned_at', 's.input_qty as qty');
        }
        $statsRow = $statsBase->orderByDesc('s.scanned_at')->orderByDesc('s.id')->first();
        if ($statsRow && (!$statsLast || strtotime($statsRow->scanned_at) > strtotime($statsLast->scanned_at))) $statsLast = $statsRow;
    }
@endphp
<section id="checker-mobile-stats" class="checker-mobile-stats" aria-label="Ringkasan scan saya">
    <div class="checker-stat-grid">
        <div><small>Transaksi di rak ini</small><strong id="checker-rack-count">{{ $statsRack }}</strong></div>
        <div><small>Transaksi saya di cycle</small><strong id="checker-cycle-count">{{ $statsTotal }}</strong></div>
    </div>
    <div class="checker-last-scan" aria-live="polite">
        <small>Terakhir tersimpan (cycle ini)</small>
        <strong id="checker-last-item">{{ $statsLast ? $statsLast->item_code.' · '.($statsLast->item_name ?? '') : 'Belum ada scan' }}</strong>
        <span id="checker-last-detail">{{ $statsLast ? ($statsLast->qty === null ? '—' : rtrim(rtrim(number_format((float) $statsLast->qty,4,'.',''), '0'), '.')).' '.$statsLast->uom_code.' · '.$statsLast->location.' · '.\Illuminate\Support\Carbon::parse($statsLast->scanned_at)->timezone(config('app.timezone'))->format('d-m H:i:s') : '' }}</span>
    </div>
</section>
