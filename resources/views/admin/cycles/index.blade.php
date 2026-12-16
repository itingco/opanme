@extends('layouts.app')
@section('title','Cycle Stock Opname')

@push('styles')
<style>
    .cycle-list-page { container-type:inline-size; width:100%; }
    .cycle-heading { display:flex; justify-content:space-between; gap:12px; align-items:center; margin-bottom:18px; flex-wrap:wrap; }
    .cycle-heading h1 { margin:0 0 5px; font-size:25px; line-height:1.2; }
    .cycle-heading p { margin:0; color:#64748b; font-size:14px; }
    .cycle-filter-card, .cycle-results { background:#fff; border:1px solid #e2e8f0; border-radius:14px; box-shadow:0 4px 18px rgba(15,23,42,.04); }
    .cycle-filter-card { padding:16px 18px; margin-bottom:16px; }
    .cycle-filter-card form { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:end; gap:14px; }
    .cycle-filter-grid { display:grid; grid-template-columns:1.45fr 1.3fr 1.2fr minmax(155px,1fr) minmax(138px,.9fr) minmax(106px,.7fr); gap:12px; }
    .cycle-field { display:grid; gap:7px; min-width:0; font-size:12px; font-weight:700; color:#475569; }
    .cycle-field input, .cycle-field select {
        min-width:0; width:100%; height:42px; border:1px solid #cbd5e1; border-radius:9px;
        background:#fff; padding:0 11px; color:#0f172a; font-size:13px; font-weight:500;
    }
    .cycle-field input:focus, .cycle-field select:focus { outline:2px solid #bfdbfe; border-color:#2563eb; }
    .cycle-filter-actions { display:flex; justify-content:flex-end; gap:8px; }
    .cycle-filter-actions .btn { font-size:14px; white-space:nowrap; }
    .cycle-results { overflow:hidden; }
    .cycle-count { font-size:13px; color:#475569; padding:14px 16px; }
    .cycle-list-page .cycle-table { width:100%; border-collapse:collapse; }
    .cycle-table th, .cycle-table td { padding:14px clamp(9px,1vw,18px); vertical-align:middle; }
    .cycle-table th { background:#f8fafc; color:#475569; font-size:11px; white-space:nowrap; border-bottom:1px solid #e2e8f0; }
    .cycle-table td { border-bottom:1px solid #f1f5f9; font-size:13px; }
    .cycle-table tr:last-child td { border-bottom:0; }
    .cycle-table tbody tr:hover { background:#fafcff; }
    .cycle-table td:first-child, .cycle-table td:last-child, .cycle-table td:nth-child(7) { white-space:nowrap; }
    .cycle-table td:nth-child(3) { width:25%; }
    .cycle-table td:nth-child(4) { width:18%; }
    .cycle-table td:nth-child(6) { max-width:220px; overflow-wrap:anywhere; }
    .cycle-link { font-weight:750; color:#1554ca; }
    .cycle-link:hover { text-decoration:underline; }
    .cycle-sub { display:block; margin-top:4px; font-size:11px; color:#64748b; }
    .cycle-tags, .cycle-actions { display:flex; flex-wrap:wrap; gap:5px; align-items:center; }
    .cycle-tag { background:#f1f5f9; color:#334155; padding:5px 8px; border-radius:7px; font-size:12px; font-weight:650; overflow-wrap:anywhere; }
    .cycle-muted { color:#64748b; }
    .cycle-empty { text-align:center; padding:35px; color:#64748b; }
    .cycle-database { font-size:12px; font-weight:700; color:#475569; }
    .cycle-status { display:inline-flex; border-radius:999px; padding:5px 9px; font-size:11px; font-weight:800; letter-spacing:.03em; background:#e2e8f0; color:#475569; }
    .cycle-status.open { background:#dcfce7; color:#166534; }
    .cycle-status.closed { background:#dbeafe; color:#1d4ed8; }
    .cycle-status.finalized { background:#0f172a; color:#fff; }
    .cycle-status.draft { background:#fef3c7; color:#92400e; }
    .cycle-creator { overflow-wrap:anywhere; }
    .cycle-creator strong { color:#0f172a; }
    .cycle-creator small { color:#64748b; font-size:11px; }
    .cycle-delete-form { margin:0; }
    .cycle-delete { border:1px solid #fecaca; background:#fff; color:#b91c1c; border-radius:8px; padding:6px 10px; font-size:11px; font-weight:750; cursor:pointer; }
    .cycle-delete:hover { background:#fef2f2; border-color:#fca5a5; }
    @@container (max-width:1240px) {
        .cycle-filter-grid { grid-template-columns:repeat(3,minmax(0,1fr)); }
        .cycle-filter-actions { flex-direction:column; gap:35px; }
        .cycle-table th, .cycle-table td { padding:12px 9px; }
        .cycle-table td:first-child .cycle-sub, .cycle-table td:nth-child(7) { white-space:normal; }
    }
    @@container (max-width:960px) {
        .cycle-list-page .cycle-table, .cycle-table tbody { display:block; min-width:0; }
        .cycle-table thead { display:none; }
        .cycle-table tbody { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,345px),1fr)); gap:12px; padding:0 12px 12px; }
        .cycle-table tbody tr { display:grid; grid-template-columns:1fr 1fr; gap:12px; border:1px solid #e2e8f0; border-radius:10px; padding:14px; align-content:start; }
        .cycle-table tbody tr td:nth-child(n) { width:auto; min-width:0; max-width:none; padding:0; border:0; white-space:normal; overflow-wrap:anywhere; }
        .cycle-table td[data-label]::before { content:attr(data-label); display:block; color:#64748b; font-size:11px; font-weight:650; margin-bottom:4px; }
        .cycle-table td:nth-child(3), .cycle-table td:nth-child(4), .cycle-table td[colspan] { grid-column:1/-1; }
        .cycle-table td:nth-child(6) { grid-area:1/2; justify-self:end; text-align:right; }
        .cycle-table td:nth-child(7) { grid-area:2/2; text-align:right; }
        .cycle-table td:last-child:not([colspan]) { justify-self:end; align-self:end; }
    }
    @@container (max-width:760px) {
        .cycle-filter-card { padding:14px; }
        .cycle-filter-card form { grid-template-columns:minmax(0,1fr); }
        .cycle-filter-actions { flex-direction:row; gap:8px; }
        .cycle-heading h1 { font-size:21px; }
        .cycle-footer .data-table-footer { align-items:stretch; flex-direction:column; padding:12px; }
        .cycle-footer .table-pager { overflow:auto; }
    }
    @@container (max-width:560px) {
        .cycle-filter-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .cycle-filter-actions .btn { flex:1; }
        .cycle-field input, .cycle-field select { padding:0 6px; }
    }
    @@container (max-width:330px) {
        .cycle-filter-grid { grid-template-columns:minmax(0,1fr); }
    }
</style>
@endpush

@section('content')
<div class="cycle-list-page">
  <header class="cycle-heading">
    <div><h1>Cycle Stock Opname</h1><p>Monitor periode opname, gerai, dan checker yang bertugas.</p></div>
    <a class="btn primary" href="{{ route('admin.cycles.create') }}">+ Buat Cycle</a>
  </header>

  <section class="cycle-filter-card" aria-label="Filter cycle opname">
    <form method="GET" action="{{ route('admin.cycles.index') }}">
      <div class="cycle-filter-grid">
        <label class="cycle-field">Cycle<input type="search" name="q" value="{{ $q }}" placeholder="Nomor cycle / database"></label>
        <label class="cycle-field">Gerai / Warehouse<input type="search" name="warehouse" value="{{ $warehouse }}" placeholder="Kode atau nama gerai"></label>
        <label class="cycle-field">Checker<input type="search" name="checker" value="{{ $checker }}" placeholder="Nama atau username"></label>
        <label class="cycle-field">Database<select name="source_database"><option value="">Semua database</option><option value="AS_INGCO" @selected($database === 'AS_INGCO')>AS_INGCO</option><option value="AS_SMI" @selected($database === 'AS_SMI')>AS_SMI</option></select></label>
        <label class="cycle-field">Status<select name="status"><option value="">Semua status</option>@foreach(['DRAFT','OPEN','CLOSED','FINALIZED'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>@endforeach</select></label>
        <label class="cycle-field">Per halaman<select name="per_page">@foreach([10,20,50,100] as $size)<option value="{{ $size }}" @selected($perPage === $size)>{{ $size }} data</option>@endforeach</select></label>
      </div>
      <div class="cycle-filter-actions"><a class="btn" href="{{ route('admin.cycles.index') }}">Reset</a><button class="btn primary" type="submit">Terapkan Filter</button></div>
    </form>
  </section>

  <section class="cycle-results">
    <div class="cycle-count">Total <strong>{{ number_format($cycles->total()) }}</strong> cycle ditemukan</div>
    <div class="table-wrap"><table class="cycle-table">
      <thead><tr><th>Cycle</th><th>Database</th><th>Gerai / Warehouse</th><th>Checker</th><th>Dibuat Oleh</th><th>Status</th><th>Mulai</th><th>Aksi</th></tr></thead>
      <tbody>
      @forelse($cycles as $cycle)
        @php
          $whs = $cycle->warehouses;
          $checkers = $cycle->assignments->pluck('checker')->filter()->unique('id')->values();
          $canDelete = $cycle->status === \App\Models\StockOpnameCycle::STATUS_DRAFT
              && (int) $cycle->created_by === (int) auth()->id();
        @endphp
        <tr>
          <td><a class="cycle-link" href="{{ route('admin.cycles.show', $cycle) }}">{{ $cycle->cycle_no }}</a><small class="cycle-sub">{{ $cycle->warehouses_count }} warehouse · {{ $cycle->assignments_count }} assignment</small></td>
          <td data-label="Database"><span class="cycle-database">{{ $cycle->source_database }}</span></td>
          <td data-label="Gerai / Warehouse"><div class="cycle-tags">@foreach($whs->take(3) as $wh)<span class="cycle-tag" title="{{ $wh->warehouse_name }}">{{ $wh->warehouse_code }} · {{ $wh->warehouse_name }}</span>@endforeach</div>@if($whs->count()>3)<small class="cycle-sub">+{{ $whs->count()-3 }} lainnya</small>@endif</td>
          <td data-label="Checker"><div class="cycle-tags">@forelse($checkers->take(4) as $person)<span class="cycle-tag">{{ $person->name }}</span>@empty<span class="cycle-muted">Belum ditugaskan</span>@endforelse</div>@if($checkers->count()>4)<small class="cycle-sub">+{{ $checkers->count()-4 }} checker lain</small>@endif</td>
          <td data-label="Dibuat oleh"><div class="cycle-creator"><strong>{{ optional($cycle->creator)->name ?: 'User tidak ditemukan' }}</strong><small>{{ optional($cycle->creator)->username ? '@'.optional($cycle->creator)->username : 'ID '.$cycle->created_by }}</small></div></td>
          <td><span class="cycle-status {{ strtolower($cycle->status) }}">{{ $cycle->status }}</span></td>
          <td data-label="Mulai">{{ optional($cycle->started_at)->format('d/m/Y H:i') ?: '—' }}</td>
          <td>
            <div class="cycle-actions">
              @if($canDelete)
                <form method="POST" action="{{ route('admin.cycles.destroy', $cycle) }}" class="cycle-delete-form" onsubmit="return confirm('Hapus cycle {{ $cycle->cycle_no }}? Cycle DRAFT beserta warehouse dan assignment-nya akan dihapus permanen.')">
                  @csrf
                  @method('DELETE')
                  <button class="cycle-delete" type="submit">Hapus</button>
                </form>
              @else
                <span class="cycle-muted">—</span>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td class="cycle-empty" colspan="8">Tidak ditemukan cycle yang sesuai filter.</td></tr>
      @endforelse
      </tbody>
    </table></div>
    <div class="cycle-footer">@include('admin.partials.table-pagination', ['paginator' => $cycles])</div>
  </section>
</div>
@endsection
