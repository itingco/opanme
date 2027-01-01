<?php

namespace App\Http\Requests\Label;

use Illuminate\Foundation\Http\FormRequest;

class GenerateLabelRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'item_code' => trim((string) $this->input('item_code')),
            'label_size' => $this->input('label_size', '10x10'),
        ]);
    }

    public function rules(): array
    {
        if ($this->input('label_type') === 'rack') {
            return [
                'rack_name' => ['required', 'string', 'max:96', 'not_regex:/[\x00-\x1f~\x7f]/'],
                'label_size' => ['required', 'in:10x10,4x3'],
            ];
        }

        return [
            'item_code' => ['required', 'string', 'max:100'],
            'qty' => ['required', 'integer', 'min:1', 'max:999999'],
            'label_size' => ['required', 'in:10x10,4x3'],
        ];
    }

    public function messages(): array
    {
        return [
            'rack_name.required' => 'Masukkan nama rak.',
            'rack_name.max' => 'Nama rak maksimal 96 karakter.',
            'rack_name.not_regex' => 'Masukkan nama rak tanpa tanda ~ atau karakter kontrol.',
            'item_code.required' => 'Pilih kode barang terlebih dahulu.',
            'qty.required' => 'Qty wajib diisi.',
            'qty.integer' => 'Qty harus angka bulat.',
            'qty.min' => 'Qty minimal 1.',
            'qty.max' => 'Qty maksimal 999999.',
            'label_size.in' => 'Pilih ukuran label 10x10 atau 4x3.',
        ];
    }
}
