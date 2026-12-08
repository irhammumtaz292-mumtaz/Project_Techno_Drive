<?php

namespace App\Http\Requests;

use App\Models\Quotation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Supervisor') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rawDate = trim((string) $this->input('tanggal_surat', ''));
        $normalizedDate = $rawDate;

        if ($rawDate !== '') {
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $rawDate)) {
                try {
                    $parsedUs = Carbon::createFromFormat('m/d/Y', $rawDate);
                    if ($parsedUs->format('m/d/Y') === $rawDate) {
                        $normalizedDate = $parsedUs->format('Y-m-d');
                    }
                } catch (\Throwable) {
                    // Biarkan nilai asli agar rule date_format menampilkan pesan error validasi.
                }
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
                try {
                    $parsedIso = Carbon::createFromFormat('Y-m-d', $rawDate);
                    if ($parsedIso->format('Y-m-d') === $rawDate) {
                        $normalizedDate = $parsedIso->format('Y-m-d');
                    }
                } catch (\Throwable) {
                    // Biarkan nilai asli agar rule date_format menampilkan pesan error validasi.
                }
            }
        }

        $company = preg_replace('/[^A-Za-z0-9_-]+/', '', strtoupper(trim((string) $this->input('company_code', ''))));
        $initial = preg_replace('/[^A-Za-z0-9_-]+/', '', strtoupper(trim((string) $this->input('initial_code', ''))));

        $this->merge([
            'perihal' => strtoupper(trim((string) $this->input('perihal', ''))),
            'company_code' => $company,
            'initial_code' => $initial,
            'tanggal_surat' => $normalizedDate,
<<<<<<< Updated upstream
        ]);
=======
            'ppn_mode' => 'include_11',
        ];
        if (is_array($items)) {
            $merge['items'] = $items;
        }
        $this->merge($merge);
>>>>>>> Stashed changes
    }

    public function rules(): array
    {
        return [
            'perihal' => ['required', 'string', Rule::in(array_keys(Quotation::PERIHAL_OPTIONS))],
            'company_code' => ['required', 'string', 'max:50'],
            'initial_code' => ['required', 'string', 'max:50'],
            'tanggal_surat' => ['required', 'date_format:Y-m-d'],
            'judul' => ['nullable', 'string', 'max:255'],
            'customer_name' => ['required', 'string', 'max:255'],
            'sales_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $user = User::find((int) $value);
                    if (! $user || ! $user->hasRole('Supervisor')) {
                        $fail('Sales harus diisi dengan user ber-role Supervisor.');
                    }
                },
            ],
            'end_user_name' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'valid_until' => ['nullable', 'date'],
            'scope' => ['required', 'string'],
            'termin' => ['nullable', 'string'],
            'asumsi' => ['nullable', 'string'],
            'exclusion' => ['nullable', 'string'],
<<<<<<< Updated upstream
            'ppn_mode' => ['required', 'in:exclude,include_11'],
            'pic_id' => ['required', 'exists:users,id'],
            'staff_ids' => ['required', 'array', 'min:1'],
            'staff_ids.*' => ['integer', 'exists:users,id'],
            'alat_uji' => ['required', 'string', 'max:2000'],
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'tgl_jatuh_tempo_kontrak' => ['required', 'date'],
            'deadline_laporan' => ['required', 'date'],
=======
            'detail_testing_item' => ['nullable', 'string'],
            'ppn_mode' => ['required', 'in:include_11'],
>>>>>>> Stashed changes
            'items' => ['required', 'array', 'min:1'],
            'items.*.deskripsi' => ['required', 'string', 'max:255'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'items.*.satuan' => ['required', 'string', 'max:50'],
<<<<<<< Updated upstream
            'items.*.harga_satuan' => ['required', 'numeric', 'min:0'],
            'items.*.biaya_satuan' => ['required', 'numeric', 'min:0'],
=======
            'items.*.harga_satuan' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'items.*.biaya_satuan' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ];
    }

    public function after(): array
    {
        return [
            function (\Illuminate\Validation\Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $items = $this->input('items', []);
                $subtotal = 0.0;
                foreach ($items as $item) {
                    $subtotal += ((int) ($item['qty'] ?? 0)) * ((float) ($item['harga_satuan'] ?? 0));
                }

                $total = round($subtotal * 1.11, 2);

                if ($total > 9999999999999.99) {
                    $validator->errors()->add(
                        'items',
                        'Total nilai quotation melebihi batas maksimal yang diizinkan (Rp 9.999.999.999.999).'
                    );
                }
            },
>>>>>>> Stashed changes
        ];
    }

    public function messages(): array
    {
        return [
            'perihal.required' => 'Perihal wajib dipilih.',
            'perihal.in' => 'Perihal harus dipilih antara QTD, LTD, atau BATD.',
            'company_code.required' => 'Kode Company untuk Nomor Surat wajib diisi.',
            'initial_code.required' => 'Initial untuk Nomor Surat wajib diisi.',
            'tanggal_surat.required' => 'Tanggal surat wajib diisi.',
            'tanggal_surat.date_format' => 'Format tanggal harus MM/DD/YYYY (contoh: 12/03/2026).',
            'sales_id.required' => 'Sales (Supervisor) wajib dipilih.',
        ];
    }
}
