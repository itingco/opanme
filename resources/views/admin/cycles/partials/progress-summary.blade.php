@if(($cycleProgress['total_sku'] ?? 0) > 0)
@php
    $totalSku = max(1, (int) $cycleProgress['total_sku']);
    $scannedSku = (int) $cycleProgress['scanned_sku'];
    $scanPercent = 100 * $scannedSku / $totalSku;
    $cards = [
        ['label' => 'All / Total SKU', 'key' => 'total_sku', 'note' => 'Seluruh item sesuai filter warehouse', 'tone' => 'neutral'],
        ['label' => 'Cocok', 'key' => 'matched_sku', 'note' => 'Variance = 0, termasuk override', 'tone' => 'green'],
        ['label' => 'Belum Scan Fisik', 'key' => 'unscanned_sku', 'note' => 'Belum ada transaksi scan fisik', 'tone' => 'blue'],
        ['label' => 'Selisih Setelah Scan Fisik', 'key' => 'scanned_variance_sku', 'note' => 'Sudah scan dan masih selisih, termasuk item Non-System yang ditemukan di fisik', 'tone' => 'red'],
    ];
@endphp
<style>
    .op-progress { container-type:inline-size; }
    .op-progress .op-head { display:flex; justify-content:space-between; align-items:flex-start; gap:10px 16px; flex-wrap:wrap; margin-bottom:14px; }
    .op-progress .op-head h2 { margin:0 0 3px; font-size:16px; font-weight:750; line-height:1.35; }
    .op-progress .op-subtitle { display:block; color:#64748b; font-size:12px; line-height:1.45; }
    .op-progress .op-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; }
    .op-progress .op-card { min-width:0; padding:14px 15px; border:1px solid #e2e8f0; border-radius:12px; background:#fff; display:flex; flex-direction:column; gap:7px; box-shadow:0 1px 2px rgba(15,23,42,.04); --op-color:#0f172a; --op-track:#64748b; --op-tint:#f1f5f9; }
    .op-progress .op-neutral { --op-color:#0f172a; --op-track:#475569; --op-tint:#f1f5f9; }
    .op-progress .op-green { --op-color:#166534; --op-track:#16a34a; --op-tint:#ecfdf3; }
    .op-progress .op-red { --op-color:#b91c1c; --op-track:#dc2626; --op-tint:#fef2f2; }
    .op-progress .op-blue { --op-color:#1d4ed8; --op-track:#2563eb; --op-tint:#eff6ff; }
    .op-progress .op-label { color:#334155; font-size:12px; font-weight:700; line-height:1.35; }
    .op-progress .op-value-row { display:flex; align-items:flex-start; justify-content:space-between; gap:8px; }
    .op-progress .op-value { color:var(--op-color); font-size:clamp(22px,2.45vw,30px); font-weight:800; line-height:1.08; letter-spacing:-.6px; font-variant-numeric:tabular-nums; }
    .op-progress .op-pct { padding:4px 9px; border-radius:999px; background:var(--op-tint); color:var(--op-color); font-size:12px; font-weight:800; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .op-progress .op-note { color:#64748b; font-size:11px; line-height:1.45; min-height:32px; overflow-wrap:anywhere; }
    .op-progress .op-track { height:5px; background:#eef2f7; border-radius:999px; overflow:hidden; margin-top:auto; }
    .op-progress .op-fill { height:100%; background:var(--op-track); border-radius:999px; }
    .op-progress .op-footer { margin-top:14px; padding-top:12px; border-top:1px solid #e2e8f0; }
    .op-progress .op-footer-row { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-bottom:8px; }
    .op-progress .op-footer-label { color:#334155; font-size:12px; }
    .op-progress .op-footer-label strong { color:#0f172a; font-size:13px; }
    .op-progress .op-scan-pct { color:#1d4ed8; font-size:18px; font-weight:800; font-variant-numeric:tabular-nums; }
    .op-progress .op-main-track { height:8px; background:#e2e8f0; border-radius:999px; overflow:hidden; }
    .op-progress .op-main-fill { height:100%; background:#2563eb; border-radius:999px; }
    .op-progress .op-footnote { display:block; color:#64748b; font-size:11px; line-height:1.5; margin-top:8px; }
    @media (max-width: 1080px) { .op-progress .op-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width: 520px) { .op-progress .op-grid { grid-template-columns:minmax(0,1fr); } }
    @container (max-width: 900px) { .op-progress .op-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @container (max-width: 460px) { .op-progress .op-grid { grid-template-columns:minmax(0,1fr); } }
</style>
<section class="panel compact-panel op-progress" aria-label="Rangkuman progress cycle">
    <div class="op-head">
        <div>
            <h2>Rangkuman Opname</h2>
            <small class="op-subtitle">Ringkasan mengikuti filter utama: All, Cocok, Belum Scan Fisik, dan Selisih Setelah Scan Fisik{{ request('warehouse_id') ? ' untuk warehouse terpilih' : '' }}.</small>
        </div>
        <small class="op-subtitle">Persentase dari total SKU</small>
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
            <span class="op-footer-label">Progress scan fisik &nbsp; <strong>{{ number_format($scannedSku) }} / {{ number_format($totalSku) }} SKU</strong></span>
            <strong class="op-scan-pct">{{ number_format($scanPercent, 1) }}%</strong>
        </div>
        <div class="op-main-track" role="progressbar" aria-label="Progress scan fisik" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($scanPercent, 1) }}">
            <div class="op-main-fill" style="width:{{ $scanPercent }}%;"></div>
        </div>
        <small class="op-footnote">Belum Scan Fisik dihitung dari item dengan <strong>0 transaksi scan</strong>. Selisih Setelah Scan Fisik hanya menampilkan item yang <strong>sudah di-scan tetapi masih selisih</strong>, termasuk item Non-System yang ditemukan di fisik.</small>
    </div>
</section>
@endif
