@if(($cycleProgress['total_sku'] ?? 0) > 0)
@php
    $totalSku = max(1, (int) $cycleProgress['total_sku']);
    $scannedSku = (int) $cycleProgress['scanned_sku'];
    $checkedSku = $totalSku - (int) $cycleProgress['unscanned_sku'];
    $overrideOnlySku = $checkedSku - $scannedSku;
    $checkedPercent = 100 * $checkedSku / $totalSku;
    $cards = [
        ['label' => 'Total SKU', 'key' => 'total_sku', 'note' => 'Semua item dalam cakupan gudang', 'tone' => 'neutral'],
        ['label' => 'Cocok', 'key' => 'matched_sku', 'note' => 'Hasil pemeriksaan sama dengan stok awal', 'tone' => 'green'],
        ['label' => 'Belum Diperiksa', 'key' => 'unscanned_sku', 'note' => 'Tanpa scan fisik dan tanpa override', 'tone' => 'blue'],
        ['label' => 'Selisih', 'key' => 'scanned_variance_sku', 'note' => 'Masih selisih setelah scan atau override', 'tone' => 'red'],
    ];
@endphp
<style>
    .op-progress { container-type:inline-size; padding:clamp(12px,1.3vw,20px); margin-bottom:16px; }
    .op-progress .op-head { display:flex; justify-content:space-between; align-items:flex-start; gap:10px 16px; flex-wrap:wrap; margin-bottom:14px; }
    .op-progress .op-head h2 { margin:0; font-size:18px; font-weight:750; line-height:1.35; }
    .op-progress .op-subtitle { display:block; color:#64748b; font-size:12px; line-height:1.45; }
    .op-progress .op-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; }
    .op-progress .op-card { min-width:0; padding:14px 15px; border:1px solid #e2e8f0; border-radius:12px; background:#fff; display:flex; flex-direction:column; gap:7px; box-shadow:0 1px 2px rgba(15,23,42,.04); --op-color:#0f172a; --op-track:#64748b; --op-tint:#f1f5f9; }
    .op-progress .op-neutral { --op-color:#0f172a; --op-track:#475569; --op-tint:#f1f5f9; }
    .op-progress .op-green { --op-color:#166534; --op-track:#16a34a; --op-tint:#ecfdf3; }
    .op-progress .op-red { --op-color:#b91c1c; --op-track:#dc2626; --op-tint:#fef2f2; }
    .op-progress .op-blue { --op-color:#1d4ed8; --op-track:#2563eb; --op-tint:#eff6ff; }
    .op-progress .op-label { color:#334155; font-size:14px; font-weight:700; line-height:1.35; }
    .op-progress .op-value-row { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px; }
    .op-progress .op-value { color:var(--op-color); font-size:clamp(22px,2.45vw,30px); font-weight:800; line-height:1.08; letter-spacing:-.6px; font-variant-numeric:tabular-nums; }
    .op-progress .op-pct { padding:4px 9px; border-radius:999px; background:var(--op-tint); color:var(--op-color); font-size:12px; font-weight:800; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .op-progress .op-note { color:#526278; font-size:12px; line-height:1.45; overflow-wrap:anywhere; }
    .op-progress .op-track { height:5px; background:#eef2f7; border-radius:999px; overflow:hidden; margin-top:auto; }
    .op-progress .op-fill { height:100%; background:var(--op-track); border-radius:999px; }
    .op-progress .op-footer { margin-top:14px; padding-top:12px; border-top:1px solid #e2e8f0; }
    .op-progress .op-footer-row { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-bottom:8px; }
    .op-progress .op-footer-label { color:#334155; font-size:13px; }
    .op-progress .op-footer-label strong { color:#0f172a; font-size:13px; }
    .op-progress .op-scan-pct { color:#1d4ed8; font-size:18px; font-weight:800; font-variant-numeric:tabular-nums; }
    .op-progress .op-main-track { height:8px; background:#e2e8f0; border-radius:999px; overflow:hidden; display:flex; }
    .op-progress .op-main-fill { height:100%; background:#2563eb; border-radius:999px; }
    .op-progress .op-breakdown { display:flex; flex-wrap:wrap; gap:5px 18px; font-size:12px; color:#475569; margin-right:auto; }
    @@container (max-width: 880px) { .op-progress .op-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @@container (max-width: 540px) {
        .op-progress .op-grid { gap:8px; }
        .op-progress .op-card { padding:11px; gap:5px; }
        .op-progress .op-label { font-size:12px; }
        .op-progress .op-pct { padding:3px 5px; font-size:11px; }
        .op-progress .op-breakdown { order:1; flex-basis:100%; gap:5px 12px; }
    }
    @@container (max-width: 305px) { .op-progress .op-grid { grid-template-columns:minmax(0,1fr); } }
</style>
<section class="panel compact-panel op-progress" aria-label="Rangkuman progress cycle">
    <div class="op-head">
        <h2>Rangkuman Opname</h2>
        <small class="op-subtitle">{{ $progressWarehouseId ? 'Gudang terpilih' : 'Semua gudang' }} · Persentase dari total SKU</small>
    </div>
    <div class="op-grid">
        @foreach($cards as $card)
            @php
                $count = (int) ($cycleProgress[$card['key']] ?? 0);
                $percent = 100 * $count / $totalSku;
            @endphp
            <article class="op-card op-{{ $card['tone'] }}">
                <span class="op-label">{{ $card['label'] }}</span>
                <div class="op-value-row">
                    <strong class="op-value">{{ number_format($count) }}</strong>
                    <span class="op-pct">{{ number_format($percent, 1) }}%</span>
                </div>
                <small class="op-note">{{ $card['note'] }}</small>
                <div class="op-track" aria-hidden="true"><div class="op-fill" style="width:{{ $percent }}%;"></div></div>
            </article>
        @endforeach
    </div>
    <div class="op-footer">
        <div class="op-footer-row">
            <span class="op-footer-label">Sudah diperiksa &nbsp; <strong>{{ number_format($checkedSku) }} / {{ number_format($totalSku) }} SKU</strong></span>
            <div class="op-breakdown">
                <span>Scan fisik <strong>{{ number_format($scannedSku) }}</strong></span>
                <span>Override tanpa scan <strong>{{ number_format($overrideOnlySku) }}</strong></span>
            </div>
            <strong class="op-scan-pct">{{ number_format($checkedPercent, 1) }}%</strong>
        </div>
        <div class="op-main-track" role="progressbar" aria-label="Progres pemeriksaan opname" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($checkedPercent, 1) }}">
            <div class="op-main-fill" style="width:{{ $checkedPercent }}%;"></div>
        </div>
    </div>
</section>
@endif
