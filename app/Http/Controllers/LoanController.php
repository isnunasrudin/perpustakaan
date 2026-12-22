<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Services\CirculationService;
use App\Services\FineCalculator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function __construct(private readonly FineCalculator $fines) {}

    public function index(Request $request, CirculationService $circulation): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'aktif');

        $loans = Loan::query()
            ->with(['borrower', 'copy.book'])
            ->when($status === 'aktif', fn ($query) => $query->active())
            ->when($status === 'terlambat', fn ($query) => $query->overdue())
            ->when($status === 'dikembalikan', fn ($query) => $query->where('status', 'dikembalikan'))
            ->when($status === 'hilang', fn ($query) => $query->where('status', 'hilang'))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('code', "%{$search}%")
                        ->orWhereHas('borrower', function ($query) use ($search): void {
                            $query->whereLike('name', "%{$search}%")
                                ->orWhereLike('username', "%{$search}%")
                                ->orWhereLike('nis_nip', "%{$search}%");
                        })
                        ->orWhereHas('copy', fn ($query) => $query->whereLike('inventory_code', "%{$search}%"));
                });
            })
            ->orderByRaw("case when status = 'dipinjam' then 0 else 1 end")
            ->orderBy('due_at')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Loan $loan) use ($circulation): Loan {
                if ($loan->isActive() && ! $loan->isOverdue()) {
                    $loan->setAttribute('max_extensions', $circulation->maxExtensionsForLoan($loan));
                }

                return $loan;
            });

        $summary = [
            'aktif' => Loan::query()->active()->count(),
            'terlambat' => Loan::query()->overdue()->count(),
            'hari_ini' => Loan::query()->whereDate('borrowed_at', today())->count(),
            'dikembalikan_hari_ini' => Loan::query()->whereDate('returned_at', today())->count(),
        ];

        return Inertia::render('Loans/Index', [
            'loans' => $loans,
            'summary' => $summary,
            'filters' => ['q' => $search, 'status' => $status],
        ]);
    }

    public function show(Loan $loan, CirculationService $circulation): Response
    {
        $loan->load([
            'borrower.classroom',
            'borrower.major',
            'copy.book.category',
            'borrowedBy',
            'returnedTo',
            'extensions.approvedBy',
            'fines.processedBy',
        ]);

        if ($loan->isActive() && ! $loan->isOverdue()) {
            $loan->setAttribute('max_extensions', $circulation->maxExtensionsForLoan($loan));
        }

        return Inertia::render('Loans/Show', [
            'loan' => $loan,
            'fineSummary' => $this->fines->summary($loan),
        ]);
    }
}
