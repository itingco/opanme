@php($combinedSources = app(\App\Services\CombinedCycleSnapshotService::class)->sources($cycle))
@push('styles')
<style>
    .combined-sources { display:flex; flex-wrap:wrap; align-items:center; gap:14px 20px; margin-bottom:16px; padding:16px 18px; }
    .combined-sources .combined-info { flex:1 1 530px; min-width:0; }
    .combined-sources h2 { margin:0; font-size:18px; }
    .combined-sources p { margin:5px 0 12px; color:#526278; font-size:13px; line-height:1.45; }
    .combined-warehouses, .combined-actions { display:flex; flex-wrap:wrap; gap:8px; }
    .combined-warehouses span { padding:6px 10px; border:1px solid #e2e8f0; border-radius:7px; background:#f8fafc; color:#334155; font-size:13px; overflow-wrap:anywhere; }
    .combined-actions { flex:0 1 auto; max-width:100%; }
    .combined-actions .btn { flex:auto; font-size:14px; text-align:center; }
</style>
@endpush
<section class="panel combined-sources">
    <div class="combined-info">
        <h2>Cycle Gabungan · {{ $combinedSources->count() }} Gudang</h2>
        <p>Fisik dihitung di area COMBINED. Stok ERP dan alokasi tetap dicatat per database dan gudang.</p>
        <div class="combined-warehouses">
            @foreach($combinedSources as $source)
                <span><strong>{{ $source->source_database }}</strong> · {{ $source->warehouse_code }} — {{ $source->warehouse_name }}</span>
            @endforeach
        </div>
    </div>
    @if($cycle->status !== 'DRAFT')
        <div class="combined-actions">
            <a class="btn primary" href="{{ route('admin.cycles.combined-allocation',$cycle) }}">Lihat Proporsi per Gudang</a>
            <a class="btn" href="{{ route('admin.cycles.combined-allocation.export',$cycle) }}">Export Excel Proporsi</a>
        </div>
    @endif
</section>
