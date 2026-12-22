<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Category;
use App\Models\CollectionType;
use App\Models\LoanRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoanRuleController extends Controller
{
    public function index(): Response
    {
        $rules = LoanRule::query()
            ->with(['category:id,code,name', 'collectionType:id,code,name'])
            ->orderBy('role')
            ->orderByRaw('(category_id is null and collection_type_id is null) desc')
            ->orderBy('collection_type_id')->orderBy('category_id')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Rules/Index', [
            'rules' => $rules,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Rules/Form', [
            'rule' => null,
            'roles' => $this->roleOptions(),
            'categories' => Category::query()->ddcClasses()->orderBy('code')->get(['id', 'code', 'name']),
            'collectionTypes' => CollectionType::query()->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $rule = LoanRule::query()->create($data);

        return redirect()->route('rules.index')
            ->with('status', 'Aturan "'.$rule->label().'" berhasil ditambahkan.');
    }

    public function edit(LoanRule $rule): Response
    {
        return Inertia::render('Rules/Form', [
            'rule' => $rule->load(['category:id,code,name', 'collectionType:id,code,name']),
            'roles' => $this->roleOptions(),
            'categories' => Category::query()->ddcClasses()->orderBy('code')->get(['id', 'code', 'name']),
            'collectionTypes' => CollectionType::query()->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function update(Request $request, LoanRule $rule): RedirectResponse
    {
        $rule->update($this->validated($request, $rule));

        return redirect()->route('rules.index')
            ->with('status', 'Aturan "'.$rule->label().'" berhasil diperbarui.');
    }

    public function destroy(LoanRule $rule): RedirectResponse
    {
        $label = $rule->label();
        $rule->delete();

        return redirect()->route('rules.index')
            ->with('status', 'Aturan "'.$label.'" berhasil dihapus.');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function roleOptions(): array
    {
        return array_map(
            fn (Role $role): array => [
                'value' => $role->value,
                'label' => $role === Role::Guru ? 'Guru / TU (termasuk Admin dan Pustakawan)' : $role->label(),
            ],
            [Role::Siswa, Role::Guru],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?LoanRule $rule = null): array
    {
        $data = $request->validate([
            'role' => ['required', Rule::in([Role::Siswa->value, Role::Guru->value])],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereIn('code', array_map('strval', array_keys(Category::DDC_CLASSES))), 'prohibits:collection_type_id'],
            'collection_type_id' => ['nullable', 'integer', 'exists:collection_types,id', 'prohibits:category_id'],
            'max_books' => ['required', 'integer', 'min:1'],
            'loan_days' => ['required', 'integer', 'min:1'],
            'max_extensions' => ['required', 'integer', 'min:0'],
            'fine_per_day' => ['required', 'integer', 'min:0'],
            'fine_max_percent' => ['required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['category_id'] = $data['category_id'] ?? null;
        $data['collection_type_id'] = $data['collection_type_id'] ?? null;
        $data['is_active'] = $request->boolean('is_active', true);

        $duplicate = LoanRule::query()
            ->where('role', $data['role'])
            ->where('collection_type_id', $data['collection_type_id'])
            ->when(
                $data['category_id'] === null,
                fn ($query) => $query->whereNull('category_id'),
                fn ($query) => $query->where('category_id', $data['category_id']),
            )
            ->when($rule, fn ($query) => $query->whereKeyNot($rule->getKey()))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'collection_type_id' => 'Aturan untuk kombinasi peran dan lingkup ini sudah ada. Ubah aturan tersebut.',
            ]);
        }

        return $data;
    }
}
