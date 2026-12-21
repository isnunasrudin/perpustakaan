<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Category;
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
            ->with('category:id,code,name')
            ->orderBy('role')
            ->orderByRaw('category_id is null desc')
            ->orderBy('category_id')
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
            'categories' => Category::query()->orderBy('code')->get(['id', 'code', 'name']),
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
            'rule' => $rule->load('category:id,code,name'),
            'roles' => $this->roleOptions(),
            'categories' => Category::query()->orderBy('code')->get(['id', 'code', 'name']),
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
            fn (Role $role): array => ['value' => $role->value, 'label' => $role->label()],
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
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'max_books' => ['required', 'integer', 'min:1', 'max:20'],
            'loan_days' => ['required', 'integer', 'min:1', 'max:180'],
            'max_extensions' => ['required', 'integer', 'min:0', 'max:10'],
            'fine_per_day' => ['required', 'integer', 'min:0', 'max:100000'],
            'fine_max_percent' => ['required', 'integer', 'min:0', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['category_id'] = $data['category_id'] ?? null;
        $data['is_active'] = $request->boolean('is_active', true);

        $duplicate = LoanRule::query()
            ->where('role', $data['role'])
            ->when(
                $data['category_id'] === null,
                fn ($query) => $query->whereNull('category_id'),
                fn ($query) => $query->where('category_id', $data['category_id']),
            )
            ->when($rule, fn ($query) => $query->whereKeyNot($rule->getKey()))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'category_id' => 'Aturan untuk kombinasi peran dan kategori ini sudah ada. Ubah aturan tersebut.',
            ]);
        }

        return $data;
    }
}
