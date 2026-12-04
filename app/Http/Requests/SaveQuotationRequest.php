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

        $items = $this->input('items');
        if (is_array($items)) {
            $normalizeMoney = static function (mixed $val): mixed {
                if (! is_string($val)) {
                    return $val;
                }
                $trimmed = trim($val);
                return preg_match('/^\d{1,3}(\.\d{3})+$/', $trimmed)
                    ? str_replace('.', '', $trimmed)
                    : $trimmed;
            };

            foreach ($items as $idx => $item) {
                if (! is_array($item)) {
                    continue;
                }
                if (array_key_exists('harga_satuan', $item)) {
                    $items[$idx]['harga_satuan'] = $normalizeMoney($item['harga_satuan']);
                }
                if (array_key_exists('biaya_satuan', $item)) {
                    $items[$idx]['biaya_satuan'] = $normalizeMoney($item['biaya_satuan']);
                }
            }
        }

        $merge = [
            'perihal' => strtoupper(trim((string) $this->input('perihal', ''))),
            'company_code' => $company,
            'initial_code' => $initial,
            'tanggal_surat' => $normalizedDate,
        ];
        if (is_array($items)) {
            $merge['items'] = $items;
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'perihal' => ['required', 'string', Rule::in(array_keys(Quotation::PERIHAL_OPTIONS))],
            'company_code' => ['required', 'string', 'max:50'],
            'initial_code' => ['required', 'string', 'max:50'],
            'tanggal_surat' => ['required', 'date_format:Y-m-d'],
            'judul' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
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
            'termin' => ['nullable', 'string'],
            'asumsi' => ['nullable', 'string'],
            'exclusion' => ['nullable', 'string'],
            'detail_testing_item' => ['nullable', 'string'],
            'ppn_mode' => ['required', 'in:exclude,include_11'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.project_title_id' => ['nullable', 'integer', 'exists:project_titles,id'],
            'items.*.deskripsi' => ['required', 'string', 'max:255'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:999999999'],
            'items.*.satuan' => ['required', 'string', 'max:50'],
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

                $total = $this->input('ppn_mode') === 'include_11'
                    ? round($subtotal * 1.11, 2)
                    : round($subtotal, 2);

                if ($total > 9999999999999.99) {
                    $validator->errors()->add(
                        'items',
                        'Total nilai quotation melebihi batas maksimal yang diizinkan (Rp 9.999.999.999.999).'
                    );
                }
            },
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
            'items.*.qty.integer' => 'Quantity harus berupa bilangan bulat tanpa desimal.',
            'items.*.qty.min' => 'Quantity minimal bernilai 1.',
            'items.*.qty.max' => 'Quantity maksimal bernilai 999.999.999.',
            'items.*.harga_satuan.numeric' => 'Harga jual/unit harus berupa angka yang valid.',
            'items.*.harga_satuan.max' => 'Harga jual/unit melebihi batas maksimal.',
            'items.*.biaya_satuan.numeric' => 'Biaya/unit harus berupa angka yang valid.',
            'items.*.biaya_satuan.max' => 'Biaya/unit melebihi batas maksimal.',
        ];
    }
}
