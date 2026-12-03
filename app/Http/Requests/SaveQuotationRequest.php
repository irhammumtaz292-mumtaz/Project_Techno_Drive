<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Supervisor') ?? false;
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'customer_name' => ['required', 'string', 'max:255'],
            'end_user_name' => ['required', 'string', 'max:255'],
            'valid_until' => ['nullable', 'date'],
            'scope' => ['required', 'string'],
            'termin' => ['nullable', 'string'],
            'asumsi' => ['nullable', 'string'],
            'exclusion' => ['nullable', 'string'],
            'ppn_mode' => ['required', 'in:exclude,include_11'],
            'pic_id' => ['required', 'exists:users,id'],
            'staff_ids' => ['required', 'array', 'min:1'],
            'staff_ids.*' => ['integer', 'exists:users,id'],
            'alat_uji' => ['required', 'string', 'max:2000'],
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'tgl_jatuh_tempo_kontrak' => ['required', 'date'],
            'deadline_laporan' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.deskripsi' => ['required', 'string', 'max:255'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'items.*.satuan' => ['required', 'string', 'max:50'],
            'items.*.harga_satuan' => ['required', 'numeric', 'min:0'],
            'items.*.biaya_satuan' => ['required', 'numeric', 'min:0'],
        ];
    }
}
