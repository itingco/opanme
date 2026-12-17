@extends('layouts.app')
@section('title', 'Summary '.$cycle->cycle_no)

@push('styles')
<style>
    .summary-table.table-wrap table { min-width:980px; }
    .summary-table th, .summary-table td { padding:11px clamp(7px,.7vw,14px); }
    .summary-table td.num { white-space:nowrap; }
    .summary-table td:nth-child(1), .summary-table td:nth-child(2), .summary-table .final-audit-readonly { overflow-wrap:anywhere; }
    .summary-table td:nth-child(1) { min-width:105px; max-width:190px; }
    .summary-table td:nth-child(2) { min-width:145px; max-width:290px; }
    .summary-table .summary-action-col { min-width:155px; }
    .summary-table .final-audit-readonly { min-width:140px; }
    .summary-table .override-editor select { max-width:100%; min-width:0; }
    /* Keep the filter and action rows independent of the viewport/sidebar width. */
    .summary-toolbar.op-summary-toolbar { display:block; padding:16px; min-width:0; }
    .op-summary-toolbar .summary-toolbar-grid { display:grid; grid-template-columns:minmax(0,1fr); gap:12px; width:100%; min-width:0; }
    .op-summary-toolbar .summary-filter { display:flex; flex-wrap:wrap; align-items:stretch; gap:10px; margin:0; width:100%; min-width:0; }
    .op-summary-toolbar .summary-filter > * { margin:0; min-width:0; box-sizing:border-box; }
    .op-summary-toolbar .summary-filter > select[name="warehouse_id"] { flex:1 1 200px; width:0; min-width:0; }
    .op-summary-toolbar .summary-filter > .summary-search { display:block; flex:1.25 1 220px; width:0; min-width:0; }
    .op-summary-toolbar .summary-filter > select[name="result_filter"] { flex:1 1 240px; width:0; min-width:0; }
    .op-summary-toolbar .summary-filter input[type="search"] { display:block; width:100%; min-width:0; box-sizing:border-box; }
    .op-summary-toolbar .summary-filter select,
    .op-summary-toolbar .summary-filter input[type="search"] { height:44px; min-height:44px; border-radius:9px; }
    .op-summary-toolbar .summary-filter > .btn { flex:0 0 auto; min-height:44px; padding:0 18px; white-space:nowrap; }
    .op-summary-toolbar .summary-export-actions { display:flex; flex-wrap:wrap; align-items:center; justify-content:flex-end; gap:10px; width:100%; min-width:0; padding-top:12px; border-top:1px solid #e2e8f0; }
    .op-summary-toolbar .summary-export-actions > * { margin:0; min-width:0; flex:0 1 auto; max-width:100%; }
    .op-summary-toolbar .summary-export-actions > .btn,
    .op-summary-toolbar .summary-export-actions > details > summary.btn { display:inline-flex; align-items:center; justify-content:center; box-sizing:border-box; min-height:42px; padding:0 16px; width:auto; max-width:100%; white-space:normal; text-align:center; }
    .op-summary-toolbar .summary-export-actions > details { position:static; width:auto; }
    .op-summary-toolbar .summary-export-actions > details[open] { flex:1 1 100%; order:1; display:block; }
    .op-summary-toolbar .summary-export-actions > details[open] > summary.btn { display:flex; width:fit-content; margin-left:auto; }
    .op-summary-toolbar .summary-export-actions > details > .summary-bulk-body,
    .op-summary-toolbar .summary-export-actions > details > .non-system-admin-form-wrap { position:static; inset:auto; box-sizing:border-box; width:100%; max-width:660px; max-height:none; margin:10px 0 0 auto; padding:16px; overflow-wrap:anywhere; box-shadow:none; }
    .op-summary-toolbar .summary-export-actions > details form,
    .op-summary-toolbar .summary-export-actions > details label { min-width:0; grid-template-columns:minmax(0,1fr); }
    .op-summary-toolbar .non-system-admin-form .grid-2 { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .op-summary-toolbar .summary-export-actions > details fieldset { min-width:0; }
    .op-summary-toolbar .summary-export-actions > details input:not([type="radio"]):not([type="checkbox"]),
    .op-summary-toolbar .summary-export-actions > details select,
    .op-summary-toolbar .summary-export-actions > details textarea { box-sizing:border-box; max-width:100%; min-width:0; }
    @@media (max-width:540px) {
        .summary-toolbar.op-summary-toolbar { padding:12px; }
        .op-summary-toolbar .summary-filter > select[name="warehouse_id"],
        .op-summary-toolbar .summary-filter > .summary-search,
        .op-summary-toolbar .summary-filter > select[name="result_filter"],
        .op-summary-toolbar .summary-filter > .btn { flex:1 1 100%; width:100%; }
        .op-summary-toolbar .summary-export-actions { justify-content:stretch; }
        .op-summary-toolbar .summary-export-actions > * { flex:1 1 140px; }
        .op-summary-toolbar .summary-export-actions > .btn,
        .op-summary-toolbar .summary-export-actions > details > summary.btn { width:100%; }
    }
</style>
@endpush

@section('content')
@php
    $canOverride = auth()->user()->can('override-cycle-qty', $cycle);
    $canEditItem = $canOverride && $cycle->status === \App\Models\StockOpnameCycle::STATUS_CLOSED;
@endphp
<div class="page-heading">
    <div>
        <h1>Summary {{ $cycle->cycle_no }}</h1>
        <p>Opening ERP vs hasil fisik. Barang yang tidak ada di ERP tetap dapat dicatat sebagai <strong>Non-System</strong> tanpa membuat master baru di ERP.</p>
    </div>
    <span class="status large {{ strtolower($cycle->status) }}">{{ $cycle->status }}</span>
</div>

@if($cycle->closing_snapshot_error && $cycle->status === \App\Models\StockOpnameCycle::STATUS_CLOSED)
    <div class="alert danger">
        Closing snapshot gagal: {{ $cycle->closing_snapshot_error }}
        <form class="inline-form" method="POST" action="{{ route('admin.cycles.retry-closing', $cycle) }}">
            @csrf
            <button class="btn small">Retry Closing Snapshot</button>
        </form>
    </div>
@endif

@if($errors->has('override'))
    <div class="alert danger">{{ $errors->first('override') }}</div>
@endif
@if($errors->has('non_system'))
    <div class="alert danger">{{ $errors->first('non_system') }}</div>
@endif
@if($errors->has('finalize'))
    <div class="alert danger">{{ $errors->first('finalize') }}</div>
@endif
@if($errors->has('report'))
    <div class="alert danger">{{ $errors->first('report') }}</div>
@endif
@if($errors->any() && !$errors->has('override') && !$errors->has('non_system') && !$errors->has('finalize') && !$errors->has('report'))
    <div class="alert danger">{{ $errors->first() }}</div>
@endif

@if(!$canOverride && in_array($cycle->status, [\App\Models\StockOpnameCycle::STATUS_OPEN, \App\Models\StockOpnameCycle::STATUS_CLOSED], true))
    <div class="alert info-lite">
        Hanya admin pembuat cycle <strong>{{ $cycle->creator?->name ?? 'ID '.$cycle->created_by }}</strong> yang dapat menambah, mengubah, atau menghapus override.
    </div>
@elseif(in_array($cycle->status, [\App\Models\StockOpnameCycle::STATUS_DRAFT, \App\Models\StockOpnameCycle::STATUS_OPEN], true))
    <div class="alert info-lite">
        Admin pembuat cycle dapat melakukan override massal saat OPEN atau CLOSED dan override per item saat CLOSED.
    </div>
@endif

@if($cycle->status === \App\Models\StockOpnameCycle::STATUS_CLOSED)
    @if(!$cycle->closing_snapshot_error && $cycle->closing_snapshot_at)
        <section class="panel finalization-panel">
            <div class="finalization-copy">
                <span class="finalization-icon">🔒</span>
                <div>
                    <h2>Siap masuk tahap FINAL</h2>
                    <p>Periksa seluruh selisih, barang Non-System, dan override terlebih dahulu. Setelah difinalisasi seluruh koreksi terkunci permanen.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.cycles.finalize', $cycle) }}" onsubmit="return confirm('FINALISASI PERMANEN? Setelah proses ini seluruh hasil, termasuk barang Non-System, akan dikunci.');">
                @csrf
                <input type="hidden" name="confirm_finalization" value="1">
                <button class="btn finalize-btn" type="submit">🔒 Finalisasi Stock Opname</button>
            </form>
        </section>
    @else
        <div class="alert warning-lite"><strong>Finalisasi belum dapat dilakukan.</strong> Closing Snapshot harus berhasil terlebih dahulu.</div>
    @endif
@endif

@if($cycle->status === \App\Models\StockOpnameCycle::STATUS_FINALIZED)
    <section class="panel finalized-banner">
        <div class="finalization-copy">
            <span class="finalization-icon">✓</span>
            <div>
                <h2>Hasil sudah FINAL dan terkunci</h2>
                <p>Difinalisasi {{ optional($cycle->finalized_at)->format('d/m/Y H:i:s') ?: '-' }} oleh <strong>{{ optional($cycle->finalizer)->name ?: 'Admin' }}</strong>. Seluruh data hanya dapat dibaca.</p>
            </div>
        </div>
        <a class="btn primary" href="{{ route('admin.cycles.final-report', $cycle) }}">📄 Download Laporan Final PDF</a>
    </section>
@endif

<div class="summary-toolbar panel compact-panel op-summary-toolbar">
    <div class="summary-toolbar-grid">
        <form class="filter-row summary-filter" method="GET">
            <select name="warehouse_id" aria-label="Filter warehouse">
                <option value="">Semua Warehouse</option>
                @foreach($cycle->warehouses as $wh)
                    <option value="{{ $wh->id }}" @selected($warehouseId === $wh->id)>{{ $wh->warehouse_code }} - {{ $wh->warehouse_name }}</option>
                @endforeach
            </select>
            <label class="summary-search"><input type="search" name="search" value="{{ request('search') }}" placeholder="Cari item code / nama barang" aria-label="Cari item"></label>
            <select name="result_filter" aria-label="Filter hasil stock opname">
                @foreach($resultFilters as $value => $label)
                    <option value="{{ $value }}" @selected($resultFilter === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit">Terapkan</button>
        </form>

        <div class="summary-export-actions">
        @if($canEditItem)
            <details class="non-system-admin-add">
                <summary class="btn non-system-add-btn">+ Barang Non-System</summary>
                <div class="non-system-admin-form-wrap">
                    <div class="non-system-panel">
                        <strong>Barang ada di fisik, tidak ada di ERP</strong>
                        <small>Entry ini hanya masuk cycle stock opname dan tidak membuat master ERP.</small>
                    </div>
                    <form method="POST" action="{{ route('admin.cycles.summary.non-system.store', $cycle) }}" class="non-system-admin-form">
                        @csrf
                        <label>Warehouse
                            <select name="warehouse_id" required>
                                <option value="">Pilih Warehouse</option>
                                @foreach($cycle->warehouses as $wh)
                                    <option value="{{ $wh->id }}">{{ $wh->warehouse_code }} - {{ $wh->warehouse_name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Barcode / Kode Temuan<input name="barcode" maxlength="150" required placeholder="Scan atau ketik barcode/kode"></label>
                        <label>Nama Barang<input name="item_name" maxlength="255" required placeholder="Nama barang fisik"></label>
                        <div class="grid-2">
                            <label>Qty Override<input type="number" name="qty" min="0" step="0.0001" value="1" required></label>
                            <label>UOM<input name="uom_code" maxlength="50" value="PCS" required></label>
                            <label>Isi per UOM<input type="number" name="ratio_to_smallest" min="0.0001" step="0.0001" value="1" required></label>
                            <label>Smallest UOM<input name="smallest_uom_code" maxlength="50" value="PCS" required></label>
                        </div>
                        <small class="muted">Contoh: 2 KRTN × 20 = 40 PCS. Jika UOM sama dengan Smallest UOM, ratio otomatis dianggap 1.</small>
                        <label>Comment<textarea name="comment" rows="3" maxlength="2000" required placeholder="Contoh: ditemukan saat recount di rak belakang"></textarea></label>
                        <button class="btn primary" type="submit">Simpan Barang Non-System</button>
                    </form>
                </div>
            </details>
        @endif
        @if($canOverride)
            @include('admin.cycles.partials.summary-bulk-tools')
        @endif
        <details>
            <summary class="btn primary">PDF Selisih &amp; Riwayat Scan</summary>
            <form class="summary-bulk-body" style="display:flex;flex-wrap:wrap;gap:12px;align-items:end;justify-content:flex-end" method="GET" action="{{ route('admin.cycles.variance.pdf', $cycle) }}">
                <input type="hidden" name="warehouse_id" value="{{ $warehouseId }}">
                <input type="hidden" name="search" value="{{ request('search') }}">
                <label style="display:grid;gap:6px">Status PDF
                    <select name="status" style="min-height:42px;max-width:100%">
                        <option value="all">Semua selisih + belum diperiksa</option>
                        <option value="checked">Kurang dan lebih saja</option>
                        <option value="less">Kurang</option>
                        <option value="more">Lebih</option>
                        <option value="pending">Belum diperiksa</option>
                    </select>
                </label>
                <label style="display:grid;gap:6px">Urutan per kelompok
                    <select name="sort" style="min-height:42px;max-width:100%">
                        <option value="largest">Selisih terbesar dulu</option>
                        <option value="smallest">Selisih terkecil dulu</option>
                        <option value="sku">Kode SKU A–Z</option>
                    </select>
                </label>
                <button type="submit" class="btn primary">Unduh PDF</button>
            </form>
        </details>
        <a class="btn excel-btn" href="{{ route('admin.cycles.summary.export', ['cycle' => $cycle, 'warehouse_id' => $warehouseId, 'search' => request('search'), 'result_filter' => $resultFilter]) }}">Export Excel</a>
            @if($cycle->status === \App\Models\StockOpnameCycle::STATUS_FINALIZED)
                <a class="btn primary" href="{{ route('admin.cycles.final-report', $cycle) }}">Laporan Final PDF</a>
            @endif
        </div>
    </div>
</div>

<section class="panel">
    <div class="summary-legend">
        <span><strong>ERP</strong> = item berasal dari snapshot/master ERP</span>
        <span><strong>NON-SYSTEM</strong> = ada di fisik tetapi tidak ditemukan di ERP</span>
        <span><strong>Final Fisik</strong> = Override jika ada, selain itu Scan Fisik</span>
        <span><strong>Variance</strong> = Final Fisik - Opening ERP</span>
        <span><strong>Belum Diperiksa</strong> = tanpa scan fisik dan tanpa override. Override 0 tetap dihitung.</span>
    </div>

    <div class="table-wrap summary-table">
        <table>
            <thead>
                <tr>
                    <th>Warehouse</th>
                    <th>Item</th>
                    <th class="summary-action-col">Override / Audit</th>
                    <th class="num">Opening</th>
                    <th class="num">Scan Fisik</th>
                    <th class="num">Override</th>
                    <th class="num">Final Fisik</th>
                    <th class="num">Variance</th>
                    <th class="num">Closing ERP</th>
                    <th class="num">Net Movement</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    @php($isNonSystem = $row->row_type === 'NON_SYSTEM')
                    @php($movementKnown = $row->closing_system_qty !== null)
                    @php($hasMovement = $movementKnown && abs((float) $row->movement_qty) > 0.00005)
                    @php($hasOverride = $row->override_qty !== null)
                    <tr class="{{ abs((float) $row->variance) > 0.00005 ? 'variance-row' : '' }} {{ $hasOverride ? 'override-active' : '' }} {{ $isNonSystem ? 'non-system-summary-row' : '' }}">
                        <td><strong>{{ $row->warehouse_code }}</strong><small>{{ $row->warehouse_name }}</small></td>
                        <td>
                            <strong>{{ $row->item_code }}</strong>
                            @if(!$isNonSystem)
                                <small><a href="{{ route('admin.cycles.photo-evidence.index', [$cycle, $row->warehouse_id, $row->item_id]) }}" style="font-weight:700;text-decoration:underline">Detail & Foto Bukti</a></small>
                            @endif
                            @if($isNonSystem)<span class="non-system-row-badge">NON-SYSTEM</span>@endif
                            <small>{{ $row->item_name }}</small>
                            @if($isNonSystem)<small>Smallest UOM: {{ $row->smallest_uom_code ?: 'PCS' }}</small>@endif
                            @if(!$isNonSystem)
                                <small><a href="{{ route('admin.cycles.summary.sampling-history', [$cycle, $row->warehouse_id, $row->item_id]) }}">Riwayat Sampling Gudang</a></small>
                            @endif
                        </td>
                        <td class="audit-cell summary-action-col">
                            @if($canEditItem)
                                <details class="override-editor action-override-editor">
                                    <summary class="btn small audit-button">{{ $hasOverride ? 'Audit / Edit' : 'Override / Audit' }}</summary>
                                    <div class="override-editor-body">
                                        <div class="audit-links">
                                            @if((int) $row->scan_count > 0)
                                                @if($isNonSystem)
                                                    <a href="{{ route('admin.cycles.scan-detail.non-system', [$cycle, $row->warehouse_id, $row->discovered_item_id]) }}">Lihat detail scan ({{ number_format($row->scan_count) }})</a>
                                                @else
                                                    <a href="{{ route('admin.cycles.scan-detail', [$cycle, $row->warehouse_id, $row->item_id]) }}">Lihat detail scan ({{ number_format($row->scan_count) }})</a>
                                                @endif
                                            @else
                                                <span class="muted">Tidak ada scan fisik</span>
                                            @endif
                                        </div>

                                        @if($hasOverride)
                                            <div class="override-audit">
                                                <strong>Override aktif: {{ number_format((float) $row->override_qty, 4, '.', ',') }} {{ $isNonSystem ? ($row->override_smallest_uom_code ?: $row->smallest_uom_code) : '' }}</strong>
                                                <small>{{ $row->override_by_name ?: 'Admin' }} · {{ $row->override_updated_at ? \Carbon\Carbon::parse($row->override_updated_at)->format('d/m/Y H:i:s') : '-' }}</small>
                                                @if($isNonSystem && $row->override_input_qty !== null)
                                                    <small>{{ number_format((float) $row->override_input_qty,4,'.',',') }} {{ $row->override_input_uom_code }} × {{ number_format((float) $row->override_ratio_used,4,'.',',') }}</small>
                                                @endif
                                                <p>{{ $row->override_comment }}</p>
                                            </div>
                                        @endif

                                        @if($isNonSystem)
                                            <form method="POST" action="{{ route('admin.cycles.summary.non-system.override', [$cycle, $row->warehouse_id, $row->discovered_item_id]) }}">
                                                @csrf @method('PUT')
                                                <div class="grid-2">
                                                    <label>Qty Override<input type="number" name="qty" min="0" step="0.0001" value="{{ $hasOverride ? (float) $row->override_input_qty : '' }}" required></label>
                                                    <label>UOM<input name="uom_code" maxlength="50" value="{{ $hasOverride ? $row->override_input_uom_code : ($row->smallest_uom_code ?: 'PCS') }}" required></label>
                                                    <label>Isi per UOM<input type="number" name="ratio_to_smallest" min="0.0001" step="0.0001" value="{{ $hasOverride ? (float) $row->override_ratio_used : 1 }}" required></label>
                                                    <label>Smallest UOM<input name="smallest_uom_code" maxlength="50" value="{{ $hasOverride ? $row->override_smallest_uom_code : ($row->smallest_uom_code ?: 'PCS') }}" required></label>
                                                </div>
                                                <label>Comment<textarea name="comment" rows="3" maxlength="2000" required>{{ $hasOverride ? $row->override_comment : '' }}</textarea></label>
                                                <button class="btn primary small" type="submit">Simpan Override</button>
                                            </form>
                                            @if($hasOverride)
                                                <form method="POST" action="{{ route('admin.cycles.summary.non-system.override.destroy', [$cycle, $row->warehouse_id, $row->discovered_item_id]) }}" onsubmit="return confirm('Hapus override Non-System? Jika ada scan, Final Fisik kembali memakai scan asli.');">
                                                    @csrf @method('DELETE')
                                                    <button class="danger-link" type="submit">Hapus Override</button>
                                                </form>
                                            @endif
                                        @else
                                            <form method="POST" action="{{ route('admin.cycles.summary.override', [$cycle, $row->warehouse_id, $row->item_id]) }}">
                                                @csrf @method('PUT')
                                                <label>Metode Override
    <select name="override_mode" required>
        <option value="add" selected>Tambah Qty ke override sebelumnya</option>
        <option value="replace">Ganti Qty override sebelumnya</option>
    </select>
    <small>Contoh: override lama 10, input 5 = 15 pada mode Tambah.</small>
</label>
                                                <label>Qty Override<input type="number" name="override_qty" min="0" step="0.0001" value="{{ $hasOverride ? (float) $row->override_qty : '' }}" required><small>Isi dalam smallest UOM yang sama dengan Opening.</small></label>
                                                <label>Comment<textarea name="comment" rows="3" maxlength="2000" required>{{ $hasOverride ? $row->override_comment : '' }}</textarea></label>
                                                <button class="btn primary small" type="submit">Simpan Override</button>
                                            </form>
                                            @if($hasOverride)
                                                <form method="POST" action="{{ route('admin.cycles.summary.override.destroy', [$cycle, $row->warehouse_id, $row->item_id]) }}" onsubmit="return confirm('Hapus override? Final fisik akan kembali memakai hasil scan asli.');">
                                                    @csrf @method('DELETE')
                                                    <button class="danger-link" type="submit">Hapus Override</button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </details>
                            @elseif($cycle->isFinalized() || !$canOverride)
                                <div class="final-audit-readonly">
                                    @if((int) $row->scan_count > 0)
                                        @if($isNonSystem)
                                            <a href="{{ route('admin.cycles.scan-detail.non-system', [$cycle, $row->warehouse_id, $row->discovered_item_id]) }}">Detail scan ({{ number_format($row->scan_count) }})</a>
                                        @else
                                            <a href="{{ route('admin.cycles.scan-detail', [$cycle, $row->warehouse_id, $row->item_id]) }}">Detail scan ({{ number_format($row->scan_count) }})</a>
                                        @endif
                                    @else
                                        <span class="muted">Tidak ada scan</span>
                                    @endif
                                    @if($hasOverride)
                                        <strong>{{ $cycle->isFinalized() ? 'Override Final' : 'Override aktif' }} {{ number_format((float) $row->override_qty, 4, '.', ',') }}</strong>
                                        @if($isNonSystem && $row->override_input_qty !== null)
                                            <small>{{ number_format((float) $row->override_input_qty,4,'.',',') }} {{ $row->override_input_uom_code }} × {{ number_format((float) $row->override_ratio_used,4,'.',',') }}</small>
                                        @endif
                                        <small>{{ $row->override_by_name ?: 'Admin' }} · {{ $row->override_updated_at ? \Carbon\Carbon::parse($row->override_updated_at)->format('d/m/Y H:i:s') : '-' }}</small>
                                        <p>{{ $row->override_comment }}</p>
                                    @else
                                        <small class="final-lock-label">🔒 Tidak ada override</small>
                                    @endif
                                </div>
                            @else
                                <div class="audit-links">
                                    @if((int) $row->scan_count > 0)
                                        @if($isNonSystem)
                                            <a href="{{ route('admin.cycles.scan-detail.non-system', [$cycle, $row->warehouse_id, $row->discovered_item_id]) }}">Detail scan</a>
                                        @else
                                            <a href="{{ route('admin.cycles.scan-detail', [$cycle, $row->warehouse_id, $row->item_id]) }}">Detail scan</a>
                                        @endif
                                    @else
                                        <span class="muted">Belum ada scan</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="num">{{ number_format((float) $row->opening_system_qty, 4, '.', ',') }}</td>
                        <td class="num">{{ number_format((float) $row->physical_qty, 4, '.', ',') }}<small>{{ number_format($row->scan_count) }} scan</small></td>
                        <td class="num">@if($hasOverride)<strong class="override-value">{{ number_format((float) $row->override_qty, 4, '.', ',') }}</strong>@else<span class="muted">-</span>@endif</td>
                        <td class="num"><strong>{{ number_format((float) $row->final_physical_qty, 4, '.', ',') }}</strong>@if($hasOverride)<small class="override-label">OVERRIDE</small>@endif</td>
                        <td class="num {{ (float) $row->variance < 0 ? 'negative' : ((float) $row->variance > 0 ? 'positive' : '') }}"><strong>{{ number_format((float) $row->variance, 4, '.', ',') }}</strong></td>
                        <td class="num">{{ $movementKnown ? number_format((float) $row->closing_system_qty, 4, '.', ',') : '-' }}</td>
                        <td class="num">
                            @if(!$movementKnown)<span class="muted">Belum ada</span>
                            @elseif($hasMovement)<span class="movement">⚠ {{ number_format((float) $row->movement_qty, 4, '.', ',') }}</span>
                            @else<span class="ok-text">0</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty">Belum ada data summary.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('admin.partials.table-pagination', ['paginator' => $rows])
</section>
@endsection
