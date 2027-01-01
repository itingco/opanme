@extends('label.layout')
@section('title', 'Cetak Label QR')
@push('head')
<style>
.label-size-options{display:flex;gap:12px;flex-wrap:wrap}.label-size-option{display:flex;gap:8px;align-items:center;padding:12px;border:1px solid #cbd5e1;border-radius:10px;background:#fff}.label-size-fieldset{border:0;padding:0;margin:0}.label-size-fieldset legend{font-weight:700;margin-bottom:8px}

.label-tabs{display:grid;grid-template-columns:1fr 1fr;gap:4px;padding:5px;margin:0 0 24px;background:#edf2fa;border-radius:13px}
.label-tabs button{min-height:44px;border:0;border-radius:9px;background:transparent;color:#334155;cursor:pointer;font:inherit;font-weight:700}
.label-tabs button[aria-selected="true"]{background:#1d4ed8;color:white;box-shadow:0 2px 5px #16387525}
.label-tabs button:focus-visible{outline:3px solid #0f172a;outline-offset:2px}
.label-panel[hidden]{display:none!important}
.label-panel .form-summary{display:block;overflow-wrap:anywhere}
.label-panel .form-summary strong{display:block;margin-top:6px}
</style>
@endpush
@section('content')
<main class="page-shell"><section class="entry-card" aria-labelledby="page-title">
<div class="entry-card__header"><h1 id="page-title">Cetak Label QR</h1><div class="label-size-chip">2 Ukuran</div></div>
@php
    $rackActive = old('label_type', request()->query('tab')) === 'rack';
@endphp
<div class="label-tabs" role="tablist" aria-label="Jenis label">
    <button type="button" role="tab" id="tab-item" aria-controls="panel-item" aria-selected="{{ $rackActive ? 'false' : 'true' }}" tabindex="{{ $rackActive ? -1 : 0 }}">Label Barang</button>
    <button type="button" role="tab" id="tab-rack" aria-controls="panel-rack" aria-selected="{{ $rackActive ? 'true' : 'false' }}" tabindex="{{ $rackActive ? 0 : -1 }}">Label Rak</button>
</div>
<div class="label-panel" role="tabpanel" id="panel-item" aria-labelledby="tab-item" @if($rackActive) hidden @endif>
@if(!$rackActive)
@if($errors->any())<div class="alert alert--error" role="alert"><strong>Label belum dapat dibuat.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@endif
<form method="POST" action="{{ route('label.preview') }}" class="label-form" id="label-form" novalidate>@csrf
<div class="field field--lookup"><label for="item_code">Cari nama atau kode barang</label><div class="lookup-wrap"><input id="item_code" name="item_code" type="text" value="{{ old('item_code') }}" maxlength="100" autocomplete="off" placeholder="Ketik nama / kode barang" aria-autocomplete="list" aria-controls="item-results" required><span class="lookup-status" id="lookup-status" aria-live="polite"></span><div class="lookup-results" id="item-results" role="listbox" hidden></div></div><small>Pilih barang dari daftar pencarian.</small></div>
<div class="field"><label for="item_name">Nama barang</label><input id="item_name" type="text" readonly tabindex="-1" placeholder="Muncul otomatis setelah barang dipilih"></div>
<div class="field"><label for="qty">Qty label</label><input id="qty" name="qty" type="number" min="1" max="999999" step="1" inputmode="numeric" value="{{ old('qty', 1) }}" required><small>Qty dibaca langsung dari QR saat scan sampling maupun cycle.</small></div>
<fieldset class="label-size-fieldset"><legend>Ukuran label</legend><div class="label-size-options"><label class="label-size-option"><input type="radio" name="label_size" value="10x10" @checked(old('label_size','10x10') === '10x10') required>10 × 10 cm</label><label class="label-size-option"><input type="radio" name="label_size" value="4x3" @checked(old('label_size','10x10') === '4x3') required>4 × 3 cm</label></div></fieldset>
<div class="form-summary"><div><span>Nilai QR yang dicetak</span><strong id="qr-preview">-</strong></div></div>
<button class="button button--primary" id="submit-button" type="submit" disabled>Pratinjau Label Barang</button><a class="button button--secondary" href="{{ url('/') }}">Kembali ke Stock Opname</a>
</form>
</div>
<div class="label-panel" role="tabpanel" id="panel-rack" aria-labelledby="tab-rack" @unless($rackActive) hidden @endunless>
@if($rackActive)
@if($errors->any())<div class="alert alert--error" role="alert"><strong>Label belum dapat dibuat.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@endif
<form method="POST" action="{{ route('label.preview') }}" class="label-form">
    @csrf
    <input type="hidden" name="label_type" value="rack">
    <div class="field">
        <label for="rack_name">Nama rak</label>
        <input id="rack_name" type="text" name="rack_name" value="{{ old('rack_name') }}" placeholder="A-01" maxlength="96" pattern="[^~]+" required autocomplete="off">
        <small>Masukkan nama saja. Contoh A-01 menghasilkan QR rak~A-01.</small>
    </div>
    <fieldset class="label-size-fieldset">
        <legend>Ukuran label rak</legend>
        <div class="label-size-options">
            @foreach(['10x10' => '10 × 10 cm', '4x3' => '4 × 3 cm'] as $size => $caption)
                <label class="label-size-option"><input type="radio" name="label_size" value="{{ $size }}" @checked(old('label_size','10x10') === $size) required>{{ $caption }}</label>
            @endforeach
        </div>
    </fieldset>
    <div class="form-summary"><span>Nilai QR yang dicetak</span><strong id="rack-preview" aria-live="polite">–</strong></div>
    <button class="button button--primary" type="submit">Pratinjau Label Rak</button>
<a class="button button--secondary" href="{{ url('/') }}">Kembali ke Stock Opname</a>
</form>
</div>
</section></main>
@endsection
@push('scripts')
<script>
(() => {
    const tabs = Array.from(document.querySelectorAll('.label-tabs [role="tab"]'));
    function selectTab(active) {
        for (const tab of tabs) {
            const selected = tab === active;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            document.getElementById(tab.getAttribute('aria-controls')).hidden = !selected;
        }
        const url = new URL(window.location.href);
        url.searchParams.set('tab', active.id === 'tab-rack' ? 'rack' : 'item');
        history.replaceState(history.state, '', url);
    }
    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => selectTab(tab));
        tab.addEventListener('keydown', event => {
            const next = {ArrowRight:1-i, ArrowLeft:1-i, Home:0, End:1}[event.key];
            if (!Number.isInteger(next)) return;
            event.preventDefault();
            selectTab(tabs[next]);
            tabs[next].focus();
        });
    });
    const input = document.getElementById('rack_name');
    function preview() {
        const name = input.value.trim();
        document.getElementById('rack-preview').textContent = name && !name.includes('~') ? 'rak~' + name : '–';
    }
    input.addEventListener('input', preview);
    preview();
})();
</script>
<script>window.itemLookupConfig={endpoint:@json(route('label.items.index')),previousCode:@json(old('item_code'))};</script>
<script src="{{ asset('label-assets/js/item-lookup.js') }}?v=20261102simpletilde" defer></script>
@endpush
