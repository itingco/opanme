@extends('layouts.app')
@section('title','Sampling Opname Harian')
@section('page-class','sampling-scanner-page sampling-mobile-page')
@section('content')
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/sampling.css') }}?v=20260930camera2">
@endpush

<div class="sampling-shell"
     data-sampling-scanner
     data-lookup-url="{{ route('gerai.checker.lookup',$cycle) }}"
     data-confirm-url="{{ route('gerai.checker.confirm',$cycle) }}">

    <div class="sampling-nav-row">
        <a class="sampling-back" href="{{ route('gerai.checker.home') }}">← Sampling Harian</a>
        <span class="sampling-count-inline"><strong id="sample-count">{{ number_format($checkCount) }}</strong> item dicek</span>
    </div>

    <div class="scan-context sampling-context">
        <div>
            <small>{{ $cycle->cycle_no }} · {{ $cycle->source_database }}</small>
            <strong>{{ $cycle->warehouse_code }}</strong>
            <span>{{ $cycle->warehouse_name }}</span>
        </div>
        <div class="location-chip">
            <span>Lokasi</span>
            <strong>{{ $cycle->location !== '' ? $cycle->location : 'Scan rak dahulu' }}</strong>
        </div>
    </div>

    @if($cycle->isOpen())
        <div id="sample-feedback" class="scan-feedback sampling-scan-feedback idle">
            <div class="feedback-icon">⌁</div>
            <div>
                <strong>Siap scan</strong>
                <span>Scan QR rak untuk memilih lokasi, lalu scan barang.</span>
            </div>
        </div>

        <div class="camera-box sampling-camera-box">
            <video id="sample-video" muted playsinline></video>
            <div class="scan-guide"><span></span></div>
            <button class="camera-start" type="button" id="sample-camera">Aktifkan Kamera</button>
        </div>

        <div class="sampling-camera-actions">
            <button class="btn primary" type="button" id="sample-camera-photo">Ambil Foto Barcode</button>
            <input type="file" id="sample-camera-photo-input" accept="image/*" capture="environment" hidden>
        </div>
        <div class="sampling-camera-note" id="sample-camera-note" hidden></div>

        <form id="sample-barcode-form" class="manual-scan sampling-manual-scan">
            <label>
                Scanner / input barcode
                <input id="sample-barcode" autocomplete="off" maxlength="150" placeholder="Barcode barang atau rak~A-01">
            </label>
            <button class="btn primary" type="submit">Proses</button>
        </form>

        <div class="sampling-validation-modal"
             id="sample-result"
             role="dialog"
             aria-modal="true"
             aria-labelledby="sample-validation-title"
             aria-describedby="sample-validation-help"
             hidden>
            <div class="sampling-modal-backdrop" aria-hidden="true"></div>

            <section class="sampling-modal-panel sampling-result-card" tabindex="-1">
                <header class="sampling-modal-header">
                    <span class="sampling-modal-kicker">ITEM DITEMUKAN</span>
                    <h2 id="sample-validation-title">Validasi Stok Fisik</h2>
                    <p id="sample-validation-help">Validasi wajib diselesaikan sebelum scan barang berikutnya.</p>
                </header>

                <div class="result-item sampling-modal-item">
                    <span id="sample-result-code">-</span>
                    <h3 id="sample-result-name">-</h3>
                    <small id="sample-result-barcode">-</small>
                </div>

                <div class="system-stock">
                    <span>STOK SISTEM · SMALLEST ON HAND</span>
                    <strong id="sample-system-qty">0</strong>
                    <small id="sample-uom">smallest UOM</small>
                </div>

                <div class="alert" id="sample-transit-stock" hidden>
                    <strong>Stok tersedia di Gudang In Transit</strong>
                    <div id="sample-transit-stock-list"></div>
                </div>

                <p class="sampling-validation-question">Apakah jumlah stok fisik di lokasi saat ini sesuai dengan stok sistem?</p>

                <div class="result-actions" id="sample-validation-actions">
                    <button type="button" class="sample-match" id="sample-match">✓ Stok Cocok</button>
                    <button type="button" class="sample-mismatch" id="sample-mismatch">✕ Ada Selisih</button>
                </div>

                <form id="sample-mismatch-form" class="mismatch-form sampling-mismatch-form" hidden>
                    <div class="mismatch-heading">
                        <strong>Masukkan stok fisik sebenarnya</strong>
                        <span>Stok sistem: <b id="sample-mismatch-system-qty">0</b></span>
                    </div>

                    <label>
                        Qty Fisik Sebenarnya
                        <input id="sample-physical-qty"
                               name="physical_qty"
                               type="number"
                               min="0"
                               step="0.0001"
                               inputmode="decimal"
                               autocomplete="off"
                               required
                               placeholder="Masukkan qty fisik">
                    </label>

                    <div class="sample-qty-difference" id="sample-qty-difference" aria-live="polite">Selisih: -</div>

                    <div class="sampling-mismatch-actions">
                        <button class="btn primary" type="submit" id="sample-mismatch-save">Simpan Hasil</button>
                        <button class="btn" type="button" id="sample-mismatch-cancel">Kembali</button>
                    </div>
                </form>

                <div class="sampling-validation-error" id="sample-validation-error" role="alert" hidden></div>

                <p class="sampling-modal-lock-note">Modal ini tidak dapat ditutup sebelum hasil validasi disimpan.</p>
            </section>
        </div>

        <details class="change-location sampling-change-location">
            <summary>Ganti Lokasi / Rak</summary>
            <form method="POST" action="{{ route('gerai.checker.location',$cycle) }}" class="location-form compact">
                @csrf
                @method('PUT')
                <label>
                    Lokasi baru
                    <input name="location" value="{{ $cycle->location }}" maxlength="255" required autocomplete="off" placeholder="Contoh: RAK A-02">
                </label>
                <button class="btn full" type="submit">Pindah Lokasi</button>
            </form>
        </details>
    @else
        <div class="alert">Sample cycle sudah CLOSED. Data hanya dapat dilihat.</div>
    @endif

    <details class="panel sampling-history-details" open>
        <summary class="sampling-history-summary">
            <span>
                <strong>Riwayat Sampling</strong>
                <small>{{ number_format($checkCount) }} item pada cycle ini</small>
            </span>
            <span class="sampling-history-chevron">⌄</span>
        </summary>

        <div class="sampling-history-content">
            @if($cycle->isOpen())
                <div class="sampling-history-actions">
                    <form method="POST" action="{{ route('gerai.checker.close',$cycle) }}" onsubmit="return confirm('Tutup sample cycle ini? Setelah ditutup tidak bisa scan lagi.')">
                        @csrf
                        <button class="btn" type="submit">Tutup Cycle</button>
                    </form>
                </div>
            @endif

            <div class="table-wrap sampling-history-table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Lokasi / Rak</th>
                            <th>Item</th>
                            <th class="num">Sistem</th>
                            <th class="num">Fisik</th>
                            <th>Hasil</th>
                        </tr>
                    </thead>
                    <tbody id="sample-history-body">
                        @forelse($checks as $check)
                            <tr>
                                <td data-label="Waktu">{{ $check->scanned_at?->format('d/m H:i:s') }}</td>
                                <td data-label="Lokasi / Rak">{{ $check->location }}</td>
                                <td data-label="Item"><strong>{{ $check->item_code }}</strong><br><small>{{ $check->item_name }}</small></td>
                                <td data-label="Sistem" class="num">{{ number_format((float)$check->system_qty,4,'.',',') }}</td>
                                <td data-label="Fisik" class="num">{{ number_format((float)$check->physical_qty,4,'.',',') }}</td>
                                <td data-label="Hasil"><span class="sample-status {{ strtolower($check->result) }}">{{ $check->result==='MATCH' ? 'Cocok':'Tidak Cocok' }}</span></td>
                            </tr>
                        @empty
                            <tr id="sample-empty-row"><td colspan="6" class="empty">Belum ada item yang disampling.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </details>
</div>

<script src="{{ asset('assets/vendor/zxing-browser.min.js') }}?v=20260930camera2"></script>
<script src="{{ asset('assets/js/sampling.js') }}?v=20261231rack1"></script>
<script>
window.addEventListener('load', function () {
    window.setTimeout(function () {
        var root = document.querySelector('[data-sampling-scanner]');
        var note = document.getElementById('sample-camera-note');
        var button = document.getElementById('sample-camera');
        if (!root || !button) return;
        if (root.dataset.samplingScannerReady !== '1') {
            if (note) {
                note.hidden = false;
                note.className = 'sampling-camera-note error';
                note.textContent = 'Script kamera belum aktif. Lakukan refresh penuh halaman. Jika tetap muncul, cek file public/assets/js/sampling.js sudah ter-copy.';
            }
            button.textContent = 'Muat Ulang Scanner';
            button.onclick = function () { window.location.reload(); };
        }
    }, 500);
});
</script>
@endsection
