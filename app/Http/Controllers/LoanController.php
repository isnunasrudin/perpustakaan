<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Services\FineCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function __construct(private readonly FineCalculator $fines) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'aktif');

        $loans = Loan::query()
            ->with(['user', 'copy.book'])
            ->when($status === 'aktif', fn ($query) => $query->active())
            ->when($status === 'terlambat', fn ($query) => $query->overdue())
            ->when($status === 'dikembalikan', fn ($query) => $query->where('status', 'dikembalikan'))
            ->when($status === 'hilang', fn ($query) => $query->where('status', 'hilang'))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('username', 'like', "%{$search}%")
                                ->orWhere('nis_nip', 'like', "%{$search}%");
                        })
                        ->orWhereHas('copy', fn ($query) => $query->where('inventory_code', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("case when status = 'dipinjam' then 0 else 1 end")
            ->orderBy('due_at')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'aktif' => Loan::query()->active()->count(),
            'terlambat' => Loan::query()->overdue()->count(),
            'hari_ini' => Loan::query()->whereDate('borrowed_at', today())->count(),
            'dikembalikan_hari_ini' => Loan::query()->whereDate('returned_at', today())->count(),
        ];

        return view('loans.index', [
            'loans' => $loans,
            'summary' => $summary,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(Loan $loan): View
    {
        $loan->load([
            'user.classroom',
            'user.major',
            'copy.book.category',
            'borrowedBy',
            'returnedTo',
            'extensions.approvedBy',
            'fines.processedBy',
        ]);

        return view('loans.show', [
            'loan' => $loan,
            'fineSummary' => $this->fines->summary($loan),
        ]);
    }
}
