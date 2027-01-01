<?php

namespace App\Http\Controllers\Label;

use App\Support\RackLabel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Label\GenerateLabelRequest;
use App\Label\Repositories\SqlServerItemRepository;
use App\Label\Support\QrPayload;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Throwable;

class LabelController extends Controller
{
    public function __construct(private readonly SqlServerItemRepository $items) {}

    public function index(): View { return view('label.index'); }

    public function preview(GenerateLabelRequest $request): View
    {
        $data = $request->validated();

        if (isset($data['rack_name'])) {
            $rack = trim($data['rack_name']);
            return view('label.print', [
                'rack' => $rack,
                'qrValue' => RackLabel::PREFIX.$rack,
                'labelSize' => $data['label_size'],
            ]);
        }

        // Always check current ERP status, even if search succeeded earlier.
        try {
            $item = $this->items->findByCode($data['item_code']);
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['item_code' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['item_code' => 'Gagal membaca database barang.']);
        }

        if ($item === null) {
            throw ValidationException::withMessages(['item_code' => 'Kode barang tidak ditemukan atau sudah nonaktif di AS_SMI.']);
        }

        if (strcasecmp(trim($item->code), 'rak') === 0) {
            throw ValidationException::withMessages(['item_code' => 'Kode RAK dicadangkan untuk penanda lokasi.']);
        }

        $qty = (int) $data['qty'];
        $qrValue = QrPayload::make($item->code, $qty);
        $labelSize = $data['label_size'];
        $printedAt = now();
        $user = $request->user();
        $printedBy = $user?->name ?: $user?->username ?: '-';

        return view('label.print', compact('item', 'qty', 'qrValue', 'labelSize', 'printedAt', 'printedBy'));
    }
}
