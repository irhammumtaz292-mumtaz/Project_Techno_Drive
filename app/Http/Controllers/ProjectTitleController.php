<?php

namespace App\Http\Controllers;

use App\Models\ProjectTitle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProjectTitleController extends Controller
{
    public function index(Request $request)
    {
        $query = ProjectTitle::query()->orderBy('name');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where('name', 'like', "%{$search}%");
        }

        $projectTitles = $query->paginate(15)->withQueryString();

        return view('project-titles.index', compact('projectTitles'));
    }

    public function create()
    {
        return view('project-titles.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);

        ProjectTitle::create($validated);

        return redirect()
            ->route('project-titles.index')
            ->with('success', "Services \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, ProjectTitle $projectTitle)
    {
        $validated = $this->validatePayload($request, $projectTitle->id);

        $projectTitle->update($validated);

        return redirect()
            ->route('project-titles.index')
            ->with('success', "Services \"{$validated['name']}\" berhasil diperbarui.");
    }

    public function destroy(ProjectTitle $projectTitle)
    {
        $name = $projectTitle->name;
        $projectTitle->delete();

        return redirect()
            ->route('project-titles.index')
            ->with('success', "Services \"{$name}\" berhasil dihapus.");
    }

    /**
     * @return array{name: string, price: float}
     */
    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        $name = preg_replace('/\s+/', ' ', trim((string) $request->input('name', '')));
        $rawPrice = trim((string) $request->input('price', ''));
        $normalizedPrice = preg_match('/^\d{1,3}(\.\d{3})+$/', $rawPrice)
            ? str_replace('.', '', $rawPrice)
            : $rawPrice;

        $validator = Validator::make(
            [
                'name' => $name,
                'price' => $normalizedPrice,
            ],
            [
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('project_titles', 'name')->ignore($ignoreId),
                    function (string $attribute, mixed $value, \Closure $fail) use ($ignoreId): void {
                        $exists = ProjectTitle::query()
                            ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $value)])
                            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                            ->exists();
                        if ($exists) {
                            $fail('Nama Services sudah terdaftar.');
                        }
                    },
                ],
                'price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            ],
            [
                'name.required' => 'Nama Services wajib diisi.',
                'name.unique' => 'Nama Services sudah terdaftar.',
                'price.required' => 'Harga wajib diisi.',
                'price.numeric' => 'Harga harus berupa angka yang valid.',
                'price.min' => 'Harga tidak boleh bernilai negatif.',
            ]
        );

        if ($validator->fails()) {
            $bag = $ignoreId ? 'edit_' . $ignoreId : 'default';
            if ($ignoreId) {
                $request->session()->flash('edit_project_title_id', $ignoreId);
            }
            $validator->validateWithBag($bag);
        }

        $validated = $validator->validated();

        return [
            'name' => (string) $validated['name'],
            'price' => round((float) $validated['price'], 2),
        ];
    }
}
