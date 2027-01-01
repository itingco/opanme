@php
    $counts = \App\Support\RackLabel::counts($session);
@endphp
<section id="checker-mobile-stats" class="checker-mobile-stats" aria-label="Ringkasan transaksi rak aktif">
    <div class="checker-stat-grid" aria-live="polite">
        <div><small>Scan saya di rak ini</small><strong id="checker-rack-count">{{ $counts['mine'] }}</strong></div>
        <div><small>Total scan di rak ini</small><strong id="checker-rack-total-count">{{ $counts['total'] }}</strong></div>
    </div>
</section>
