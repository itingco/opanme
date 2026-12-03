@php
    // Both counters are scoped to this cycle, warehouse and rack.
    // The second counter is aggregate only; no other user's scan details are exposed.
    $statsMine = 0;
    $statsTotalRack = 0;
    foreach (['scan_transactions', 'discovered_scan_transactions'] as $statsTable) {
        $rackQuery = \Illuminate\Support\Facades\DB::table($statsTable)
            ->where('cycle_id', $session->cycle_id)
            ->where('warehouse_id', $session->warehouse_id)
            ->where('location', $session->location);
        $statsMine += (clone $rackQuery)->where('checker_id', auth()->id())->count();
        $statsTotalRack += $rackQuery->count();
    }
@endphp
<section id="checker-mobile-stats" class="checker-mobile-stats" aria-label="Ringkasan transaksi rak aktif">
    <div class="checker-stat-grid" aria-live="polite">
        <div><small>Scan saya di rak ini</small><strong id="checker-rack-count">{{ $statsMine }}</strong></div>
        <div><small>Total scan di rak ini</small><strong id="checker-rack-total-count">{{ $statsTotalRack }}</strong></div>
    </div>
</section>
