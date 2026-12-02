@extends('layouts.app')
@section('title', 'History Scan Saya')
@section('page-class', 'checker-page')
@section('content')
<div class="checker-history">
    <div class="checker-heading"><h1>History Scan Saya</h1><p>Lihat transaksi scan Anda sendiri, termasuk lokasi rak, jumlah barang dan foto bukti yang tersimpan.</p></div>
    <form method="GET" action="{{ route($historyPrefix.'index') }}" class="history-filter">
        <label for="history-cycle">Pilih Cycle</label>
        <div class="history-filter-row">
            <select id="history-cycle" name="cycle_id" required @disabled($cycles->isEmpty())>
                @forelse($cycles as $option)
                    <option value="{{ $option->id }}" @selected($cycle && $cycle->id === $option->id)>{{ $option->cycle_no }} · {{ $option->source_database }} · {{ $option->status }}</option>
                @empty
                    <option value="">Belum ada cycle</option>
                @endforelse
            </select>
            <button class="btn primary" type="submit" @disabled($cycles->isEmpty())>Tampilkan</button>
        </div>
    </form>
    @if($cycle)
        @include('checker.partials_cycle_context', ['cycle' => $cycle])
        <div class="history-summary"><div><strong>{{ number_format($scans->total(), 0, ',', '.') }}</strong><span> transaksi scan</span></div><small>Terbaru di atas · Semua lokasi Anda dalam cycle ini</small></div>
        <div class="history-list">
            @forelse($scans as $scan)
                @php
                    $manual = str_starts_with($scan->alias_code, 'MANUAL:') || str_starts_with($scan->alias_code, 'MANUAL-PHOTO:');
                    $kind = $scan->scan_type === 'non-system' ? 'Non-System' : ($manual ? 'Input Manual' : 'Barcode / QR');
                    $qty = $scan->input_qty === null ? '—' : rtrim(rtrim(number_format((float) $scan->input_qty, 4, ',', '.'), '0'), ',');
                @endphp
                <article class="history-item">
                    <div class="history-item-main">
                        <div class="history-item-heading"><div><small>{{ $kind }}</small><strong>{{ $scan->item_code }}</strong><span>{{ $scan->item_name ?: '—' }}</span></div><div class="history-qty"><small>Qty Input</small><strong>{{ $qty }}</strong><span>{{ $scan->uom_code }}</span></div></div>
                        <div class="history-meta"><span><b>Gudang:</b> {{ $scan->warehouse_code }}</span><span><b>Rak:</b> {{ $scan->location }}</span><span><b>Waktu:</b> {{ \Illuminate\Support\Carbon::parse($scan->scanned_at)->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</span>@if(!$manual)<span><b>Barcode:</b> {{ $scan->alias_code }}</span>@endif</div>
                    </div>
                    @if($scan->has_photo)
                        @php($photoUrl = route($historyPrefix.'photo', ['cycle' => $cycle->id, 'scanId' => $scan->id]))
                        <a class="history-photo" href="{{ $photoUrl }}" target="_blank" rel="noopener noreferrer"><img src="{{ $photoUrl }}" alt="Foto bukti {{ $scan->item_code }}" loading="lazy" width="112" height="84"><span>Lihat foto ↗</span></a>
                    @else
                        <div class="history-no-photo">Tanpa foto</div>
                    @endif
                </article>
            @empty
                <div class="empty large-empty">Belum ada hasil scan Anda pada cycle ini.</div>
            @endforelse
        </div>
        @if($scans->hasPages())
            <nav class="history-pages" aria-label="Halaman history">
                @if($scans->onFirstPage())<span>Sebelumnya</span>@else<a class="btn" href="{{ $scans->previousPageUrl() }}">Sebelumnya</a>@endif
                <small>Halaman {{ $scans->currentPage() }} / {{ $scans->lastPage() }}</small>
                @if($scans->hasMorePages())<a class="btn" href="{{ $scans->nextPageUrl() }}">Selanjutnya</a>@else<span>Selanjutnya</span>@endif
            </nav>
        @endif
    @else
        <div class="empty large-empty">Belum ada cycle yang ditugaskan atau pernah Anda kerjakan.</div>
    @endif
</div>
@endsection
@push('styles')
<style>
.checker-history{max-width:900px;margin:0 auto}.history-filter,.history-item{background:#fff;border:1px solid #d9e2ef;border-radius:14px;padding:16px;margin:12px 0}.history-filter label{display:block;font-weight:700;margin-bottom:8px}.history-filter-row{display:flex;gap:8px;align-items:stretch}.history-filter select{flex:1;min-width:0;max-width:100%;border:1px solid #cbd5e1;border-radius:9px;background:#fff;padding:10px;color:#172b4d}.history-summary{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:12px 0;color:#475569}.history-summary strong{font-size:23px;color:#172b4d}.history-item{display:flex;gap:16px;align-items:center;margin:8px 0}.history-item-main{flex:1;min-width:0}.history-item-heading{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}.history-item-heading>div{display:grid;gap:4px;min-width:0;overflow-wrap:anywhere}.history-item-heading small,.history-meta,.history-no-photo{color:#64748b;font-size:12px}.history-item-heading strong{font-size:17px;color:#172b4d}.history-item-heading span{font-size:13px}.history-qty{text-align:right;flex-shrink:0}.history-meta{display:flex;flex-wrap:wrap;gap:6px 12px;margin-top:12px;overflow-wrap:anywhere}.history-photo{flex-shrink:0;text-align:center;display:grid;gap:4px;color:#1d4ed8;font-size:12px;text-decoration:none}.history-photo img{object-fit:contain;border-radius:8px;background:#f1f5f9}.history-no-photo{flex-shrink:0;text-align:center;width:112px}.history-pages{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin:16px 0}.history-pages>span{color:#94a3b8;font-size:13px}@media(max-width:560px){.history-item{padding:12px;gap:8px;align-items:flex-start}.history-photo img{width:76px;height:68px}.history-no-photo{width:76px}.history-filter-row{flex-direction:column}.history-item-heading strong{font-size:15px}.history-meta{display:grid;gap:5px}}
</style>
@endpush
