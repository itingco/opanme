@if(($cycleProgress['total_sku'] ?? 0) > 0)
@php
    $scanPercent = 100 * $cycleProgress['scanned_sku'] / $cycleProgress['total_sku'];
@endphp
<section class="panel compact-panel" aria-label="Rangkuman progress cycle">
    <div class="panel-head">
        <div>
            <h2>Rangkuman Opname</h2>
            <small>Total SKU dibandingkan dengan hasil fisik terakhir{{ request('warehouse_id') ? ' untuk warehouse terpilih' : '' }}.</small>
        </div>
    </div>
    <div class="metric-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%, 245px),1fr));">
        <article class="metric">
            <span>Total SKU</span>
            <strong style="display:block;">{{ number_format($cycleProgress['total_sku']) }}</strong>
            <small style="display:block;">Seluruh item per warehouse</small>
        </article>
        <article class="metric">
            <span>Sudah Cocok</span>
            <strong style="display:block;color:#15803d;">{{ number_format($cycleProgress['matched_sku']) }}</strong>
            <small style="display:block;">Variance = 0 (termasuk override)</small>
        </article>
        <article class="metric">
            <span>Masih Selisih</span>
            <strong style="display:block;color:#b91c1c;">{{ number_format($cycleProgress['variance_sku']) }}</strong>
            <small style="display:block;">Total selisih sebelum &amp; setelah scan</small>
        </article>
        <article class="metric">
            <span>Belum Scan Fisik</span>
            <strong style="display:block;color:#a16207;">{{ number_format($cycleProgress['unscanned_sku']) }}</strong>
            <small style="display:block;">Seluruh item tanpa transaksi scan</small>
        </article>
        <article class="metric">
            <span>Selisih Belum Scan Fisik</span>
            <strong style="display:block;color:#a16207;">{{ number_format($cycleProgress['unscanned_variance_sku']) }}</strong>
            <small style="display:block;">Variance tidak nol, belum ada scan</small>
        </article>
        <article class="metric">
            <span>Selisih Setelah Scan Fisik</span>
            <strong style="display:block;color:#b91c1c;">{{ number_format($cycleProgress['scanned_variance_sku']) }}</strong>
            <small style="display:block;">Sudah scan, perlu review / override</small>
        </article>
    </div>
    <div style="margin-top:12px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
            <small>Progress scan fisik: <strong>{{ number_format($cycleProgress['scanned_sku']) }} / {{ number_format($cycleProgress['total_sku']) }} SKU</strong></small>
            <strong>{{ number_format($scanPercent, 1) }}%</strong>
        </div>
        <div role="progressbar" aria-label="Progress scan fisik" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($scanPercent, 1) }}" style="height:8px;background:#e5e7eb;border-radius:999px;overflow:hidden;">
            <div style="height:100%;width:{{ $scanPercent }}%;background:#2563eb;border-radius:999px;"></div>
        </div>
        <small style="display:block;margin-top:6px;">Status scan berdasarkan jumlah transaksi scan, bukan Qty Fisik. Kartu belum scan dapat beririsan dengan kartu cocok jika ada override.</small>
    </div>
</section>
@endif
