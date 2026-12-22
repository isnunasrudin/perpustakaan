<?php

namespace App\Http\Controllers;

use App\Enums\FineType;
use App\Models\Fine;
use App\Models\Loan;
use App\Services\CirculationService;
use App\Services\FineCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FineController extends Controller
{
    public function __construct(
        private readonly CirculationService $circulation,
        private readonly FineCalculator $calculator,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'belum');
        $type = (string) $request->query('type', '');
        $fineId = $request->integer('fine_id') ?: null;

        $fines = Fine::query()
            ->with(['borrower', 'loan.copy.book', 'processedBy'])
            ->when($fineId, fn ($query) => $query->where('id', $fineId))
            ->when($status === 'belum', fn ($query) => $query->unpaid())
            ->when($status === 'lunas', fn ($query) => $query->whereColumn('paid_amount', '>=', 'amount'))
            ->when($type !== '', fn ($query) => $query->where('type', $type))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereHas('borrower', function ($query) use ($search): void {
                        $query->whereLike('name', "%{$search}%")
                            ->orWhereLike('username', "%{$search}%")
                            ->orWhereLike('nis_nip', "%{$search}%");
                    })->orWhereHas('loan', fn ($query) => $query->whereLike('code', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'belum' => (int) Fine::query()->unpaid()->sum(DB::raw('amount - paid_amount')),
            'jumlah_belum' => Fine::query()->unpaid()->count(),
            'lunas_bulan_ini' => (int) Fine::query()
                ->whereColumn('paid_amount', '>=', 'amount')
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('amount'),
        ];

        // Denda berjalan: pinjaman aktif yang sudah lewat jatuh tempo (belum dicatat sebagai denda).
        $accruing = Loan::query()
            ->overdue()
            ->with(['borrower', 'copy:id,inventory_code,book_id,price', 'copy.book:id,title'])
            ->orderBy('due_at')
            ->paginate(15, ['*'], 'accruing_page')
            ->withQueryString()
            ->through(function (Loan $loan): array {
                $summary = $this->calculator->summary($loan);

                return [
                    'id' => $loan->id,
                    'code' => $loan->code,
                    'status' => $loan->status->value,
                    'is_overdue' => $loan->isOverdue(),
                    'extensions_count' => $loan->extensions_count,
                    'copy' => $loan->copy?->only(['id', 'inventory_code']),
                    'member' => $loan->borrower?->name,
                    'borrower' => $loan->borrower?->only(['id', 'name', 'role', 'role_label']),
                    'book' => $loan->copy?->book?->only(['id', 'title']),
                    'username' => $loan->borrower?->username,
                    'title' => $loan->copy?->book?->title,
                    'inventory_code' => $loan->copy?->inventory_code,
                    'due_at' => $loan->due_at?->toIso8601String(),
                    'days' => $summary['days'],
                    'rate' => $summary['rate'],
                    'amount' => $summary['amount'],
                ];
            });

        $accruingSummary = Cache::remember('fines.accruing.summary', now()->addMinute(), function (): array {
            $loans = Loan::query()
                ->overdue()
                ->with(['borrower', 'copy:id,price', 'copy.book:id,category_id,collection_type_id'])
                ->select(['id', 'borrower_type', 'borrower_id', 'book_copy_id', 'due_at'])
                ->lazyById(500);

            $total = 0;
            $count = 0;
            $members = [];

            foreach ($loans as $loan) {
                $count++;
                $total += $this->calculator->summary($loan)['amount'];
                $members[$loan->borrower_type.'#'.$loan->borrower_id] = true;
            }

            return ['count' => $count, 'total' => $total, 'members' => count($members)];
        });

        return Inertia::render('Fines/Index', [
            'accruing' => $accruing,
            'accruingSummary' => $accruingSummary,
            'fines' => $fines,
            'summary' => $summary,
            'filters' => ['q' => $search, 'status' => $status, 'type' => $type, 'fine_id' => $fineId],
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

        return back()->with('status', 'Pembayaran '.formatRupiah($amount).' dicatat untuk '.$fine->borrower?->name.'.'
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

        return back()->with('status', 'Denda '.formatRupiah($fine->amount).' atas nama '.$fine->borrower?->name.' dibebaskan.');
    }
}
