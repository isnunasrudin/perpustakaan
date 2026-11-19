<?php

namespace App\Http\Controllers;

use App\Enums\FineType;
use App\Models\Fine;
use App\Services\CirculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FineController extends Controller
{
    public function __construct(private readonly CirculationService $circulation) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'belum');
        $type = (string) $request->query('type', '');

        $fines = Fine::query()
            ->with(['user', 'loan.copy.book', 'processedBy'])
            ->when($status === 'belum', fn ($query) => $query->unpaid())
            ->when($status === 'lunas', fn ($query) => $query->whereColumn('paid_amount', '>=', 'amount'))
            ->when($type !== '', fn ($query) => $query->where('type', $type))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereHas('user', function ($query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('nis_nip', 'like', "%{$search}%");
                    })->orWhereHas('loan', fn ($query) => $query->where('code', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'belum' => (int) Fine::query()->unpaid()->get()->sum(fn (Fine $fine): int => $fine->outstanding()),
            'jumlah_belum' => Fine::query()->unpaid()->count(),
            'lunas_bulan_ini' => (int) Fine::query()
                ->whereColumn('paid_amount', '>=', 'amount')
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('amount'),
        ];

        return Inertia::render('Fines/Index', [
            'fines' => $fines,
            'summary' => $summary,
            'filters' => ['q' => $search, 'status' => $status, 'type' => $type],
            'types' => array_map(
                fn (FineType $fineType): array => ['value' => $fineType->value, 'label' => $fineType->label()],
                FineType::cases(),
            ),
        ]);
    }

    public function pay(Request $request, Fine $fine): RedirectResponse
    {
        if ($fine->isPaid()) {
            return back()->withErrors(['fine' => 'Denda ini sudah lunas atau sudah dibebaskan.']);
        }

        $data = $request->validate([
            'amount' => ['nullable', 'integer', 'min:1', 'max:'.$fine->outstanding()],
        ], [
            'amount.max' => 'Nominal pembayaran melebihi sisa denda ('.formatRupiah($fine->outstanding()).').',
        ]);

        $amount = (int) ($data['amount'] ?? $fine->outstanding());
        $paid = min($fine->amount, $fine->paid_amount + $amount);

        $fine->forceFill([
            'paid_amount' => $paid,
            'paid_at' => $paid >= $fine->amount ? now() : null,
            'processed_by' => $request->user()->id,
        ])->save();

        return back()->with('status', 'Pembayaran '.formatRupiah($amount).' dicatat untuk '.$fine->user->name.'.'
            .($fine->isPaid() ? ' Denda lunas.' : ' Sisa '.formatRupiah($fine->outstanding()).'.'));
    }

    public function waive(Request $request, Fine $fine): RedirectResponse
    {
        if ($fine->isPaid()) {
            return back()->withErrors(['fine' => 'Denda ini sudah lunas atau sudah dibebaskan.']);
        }

        $data = $request->validate([
            'waived_reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'waived_reason.required' => 'Alasan pembebasan wajib diisi.',
            'waived_reason.min' => 'Alasan pembebasan minimal 5 karakter.',
        ]);

        $this->circulation->waiveFine($fine, $data['waived_reason'], $request->user());

        return back()->with('status', 'Denda '.formatRupiah($fine->amount).' atas nama '.$fine->user->name.' dibebaskan.');
    }
}
