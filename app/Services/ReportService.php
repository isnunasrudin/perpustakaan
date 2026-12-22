<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Loan;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Daftar jenis laporan yang tersedia.
     *
     * @var array<string, array{label: string, description: string}>
     */
    public const TYPES = [
        'sirkulasi' => [
            'label' => 'Sirkulasi',
            'description' => 'Seluruh transaksi peminjaman pada periode terpilih.',
        ],
        'terlambat' => [
            'label' => 'Keterlambatan',
            'description' => 'Pinjaman yang melewati jatuh tempo (masih aktif atau sudah kembali terlambat).',
        ],
        'buku-populer' => [
            'label' => 'Buku terpopuler',
            'description' => 'Peringkat judul berdasarkan jumlah peminjaman.',
        ],
        'inventaris' => [
            'label' => 'Inventaris per kelas DDC',
            'description' => 'Rekap judul dan eksemplar beserta statusnya.',
        ],
        'inventaris-jenis' => [
            'label' => 'Inventaris per jenis koleksi',
            'description' => 'Rekap koleksi berdasarkan jenis operasional.',
        ],
        'denda' => [
            'label' => 'Rekap denda',
            'description' => 'Denda yang tercatat pada periode terpilih.',
        ],
        'eksemplar-bermasalah' => [
            'label' => 'Eksemplar rusak & hilang',
            'description' => 'Daftar eksemplar yang perlu ditindaklanjuti.',
        ],
    ];

    /**
     * Bangun laporan: kolom, baris, ringkasan, dan total.
     *
     * @return array{jenis: string, label: string, description: string, columns: array<int, array{key: string, label: string, align?: string}>, rows: LengthAwarePaginator|array<int, array<string, mixed>>, summary: array<int, array{label: string, value: string|int}>, total: int}
     */
    public function build(string $jenis, CarbonInterface $from, CarbonInterface $to, ?int $perPage = 20): array
    {
        $payload = match ($jenis) {
            'terlambat' => $this->lateReport($from, $to, $perPage),
            'buku-populer' => $this->popularBooksReport($from, $to, $perPage),
            'inventaris' => $this->inventoryReport($perPage),
            'inventaris-jenis' => $this->inventoryReport($perPage, true),
            'denda' => $this->finesReport($from, $to, $perPage),
            'eksemplar-bermasalah' => $this->problemCopiesReport($perPage),
            default => $this->circulationReport($from, $to, $perPage),
        };

        return [
            'jenis' => $jenis,
            'label' => self::TYPES[$jenis]['label'],
            'description' => self::TYPES[$jenis]['description'],
            ...$payload,
        ];
    }

    /**
     * @return array{columns: array<int, array<string, string>>, rows: mixed, summary: array<int, array<string, mixed>>, total: int}
     */
    private function circulationReport(CarbonInterface $from, CarbonInterface $to, ?int $perPage): array
    {
        $query = Loan::query()
            ->with(['borrower', 'copy:id,inventory_code,book_id', 'copy.book:id,title'])
            ->whereBetween('borrowed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('borrowed_at');

        $summaryQuery = clone $query;

        $rows = $this->rows($query, $perPage, fn (Loan $loan): array => [
            '_resources' => $this->loanResources($loan),
            'code' => $loan->code,
            'borrowed_at' => formatTanggal($loan->borrowed_at, 'short'),
            'member' => $loan->borrower?->name ?? '—',
            'nis_nip' => $loan->borrower?->nis_nip ?: ($loan->borrower?->username ?? '—'),
            'title' => $loan->copy?->book?->title ?? '—',
            'inventory_code' => $loan->copy?->inventory_code ?? '—',
            'due_at' => formatTanggal($loan->due_at, 'short'),
            'returned_at' => $loan->returned_at ? formatTanggal($loan->returned_at, 'short') : '—',
            'status' => $loan->is_overdue ? 'Terlambat' : $loan->status_label,
        ]);

        return [
            'columns' => [
                ['key' => 'code', 'label' => 'Kode'],
                ['key' => 'borrowed_at', 'label' => 'Pinjam'],
                ['key' => 'member', 'label' => 'Anggota'],
                ['key' => 'nis_nip', 'label' => 'NIS/NIP'],
                ['key' => 'title', 'label' => 'Judul'],
                ['key' => 'inventory_code', 'label' => 'Eksemplar'],
                ['key' => 'due_at', 'label' => 'Jatuh tempo'],
                ['key' => 'returned_at', 'label' => 'Kembali'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Transaksi', 'value' => $summaryQuery->count()],
                ['label' => 'Masih dipinjam', 'value' => (clone $summaryQuery)->where('status', LoanStatus::Dipinjam->value)->count()],
                ['label' => 'Terlambat', 'value' => (clone $summaryQuery)->active()->where('due_at', '<', today())->count()],
                ['label' => 'Hilang', 'value' => (clone $summaryQuery)->where('status', LoanStatus::Hilang->value)->count()],
            ],
            'total' => $summaryQuery->count(),
        ];
    }

    /**
     * @return array{columns: array<int, array<string, string>>, rows: mixed, summary: array<int, array<string, mixed>>, total: int}
     */
    private function lateReport(CarbonInterface $from, CarbonInterface $to, ?int $perPage): array
    {
        $query = Loan::query()
            ->with(['borrower', 'borrower.classroom', 'copy:id,inventory_code,book_id', 'copy.book:id,title'])
            ->where('borrowed_at', '<=', $to->copy()->endOfDay())
            ->where('due_at', '<', $to->copy()->endOfDay())
            ->where(function (Builder $query) use ($to): void {
                $query->whereNull('returned_at')
                    ->orWhere(fn (Builder $query) => $query->whereColumn('returned_at', '>', 'due_at')
                        ->where('returned_at', '<=', $to->copy()->endOfDay()));
            })
            ->orderBy('due_at');

        $summaryQuery = clone $query;

        $rows = $this->rows($query, $perPage, function (Loan $loan): array {
            $end = $loan->returned_at ?? now();
            $days = $loan->due_at->lt($end) ? (int) $loan->due_at->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) : 0;

            return [
                '_resources' => [
                    ...$this->loanResources($loan),
                    'classroom' => ['kind' => 'classroom', 'record' => $loan->borrower?->classroom?->only('id')],
                ],
                'code' => $loan->code,
                'member' => $loan->borrower?->name ?? '—',
                'classroom' => $loan->borrower?->classroom?->name ?? ($loan->borrower?->classroom_name ?? '—'),
                'title' => $loan->copy?->book?->title ?? '—',
                'due_at' => formatTanggal($loan->due_at, 'short'),
                'returned_at' => $loan->returned_at ? formatTanggal($loan->returned_at, 'short') : 'Belum kembali',
                'days_late' => $days.' hari',
                'status' => $loan->returned_at ? 'Sudah kembali' : 'Masih dipinjam',
            ];
        });

        return [
            'columns' => [
                ['key' => 'code', 'label' => 'Kode'],
                ['key' => 'member', 'label' => 'Anggota'],
                ['key' => 'classroom', 'label' => 'Kelas'],
                ['key' => 'title', 'label' => 'Judul'],
                ['key' => 'due_at', 'label' => 'Jatuh tempo'],
                ['key' => 'returned_at', 'label' => 'Kembali'],
                ['key' => 'days_late', 'label' => 'Terlambat'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Pinjaman terlambat', 'value' => $summaryQuery->count()],
                ['label' => 'Masih dipinjam', 'value' => (clone $summaryQuery)->whereNull('returned_at')->count()],
                ['label' => 'Sudah kembali', 'value' => (clone $summaryQuery)->whereNotNull('returned_at')->count()],
                ['label' => 'Periode s.d.', 'value' => formatTanggal($to, 'short')],
            ],
            'total' => $summaryQuery->count(),
        ];
    }

    /**
     * @return array{columns: array<int, array<string, string>>, rows: mixed, summary: array<int, array<string, mixed>>, total: int}
     */
    private function popularBooksReport(CarbonInterface $from, CarbonInterface $to, ?int $perPage): array
    {
        $query = Book::query()
            ->with(['authors' => fn ($query) => $query->orderBy('authors.name')])
            ->join('book_copies', 'book_copies.book_id', '=', 'books.id')
            ->join('loans', 'loans.book_copy_id', '=', 'book_copies.id')
            ->whereBetween('loans.borrowed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->groupBy('books.id', 'books.title')
            ->selectRaw('books.id, books.title, count(*) as total')
            ->orderByDesc('total');

        $total = (int) DB::query()->fromSub($query, 'r')->sum('r.total');

        $rows = $this->rows($query, $perPage, fn (Book $book): array => [
            '_resources' => ['title' => ['kind' => 'book', 'record' => $book->only('id')]],
            'title' => $book->title,
            'author' => $book->author_names ?: '—',
            'total' => $book->total.' kali',
        ]);

        return [
            'columns' => [
                ['key' => 'title', 'label' => 'Judul'],
                ['key' => 'author', 'label' => 'Pengarang'],
                ['key' => 'total', 'label' => 'Dipinjam'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Total peminjaman', 'value' => $total],
                ['label' => 'Judul terpinjam', 'value' => (int) DB::query()->fromSub($query, 'r')->count()],
                ['label' => 'Periode', 'value' => formatTanggal($from, 'short').' – '.formatTanggal($to, 'short')],
            ],
            'total' => $total,
        ];
    }

    /**
     * @return array{columns: array<int, array<string, string>>, rows: mixed, summary: array<int, array<string, mixed>>, total: int}
     */
    private function inventoryReport(?int $perPage, bool $byType = false): array
    {
        $table = $byType ? 'collection_types' : 'categories';
        $foreignKey = $byType ? 'collection_type_id' : 'category_id';
        $label = $byType ? 'Jenis koleksi' : 'Kelas DDC';
        $query = DB::table($table)
            ->when(! $byType, fn ($query) => $query->whereIn('categories.code', array_map('strval', array_keys(Category::DDC_CLASSES))))
            ->leftJoin('books', function ($join) use ($table, $foreignKey): void {
                $join->on('books.'.$foreignKey, '=', $table.'.id')->whereNull('books.deleted_at');
            })
            ->leftJoin('book_copies', function ($join): void {
                $join->on('book_copies.book_id', '=', 'books.id')->whereNull('book_copies.deleted_at');
            })
            ->groupBy($table.'.id', $table.'.code', $table.'.name')
            ->selectRaw("{$table}.id as id, {$table}.code as code, {$table}.name as name,
                count(distinct books.id) as titles,
                count(book_copies.id) as copies,
                sum(case when book_copies.status = 'tersedia' then 1 else 0 end) as available,
                sum(case when book_copies.status = 'dipinjam' then 1 else 0 end) as borrowed,
                sum(case when book_copies.status = 'rusak' then 1 else 0 end) as damaged,
                sum(case when book_copies.status = 'hilang' then 1 else 0 end) as lost")
            ->orderBy($table.'.code');

        $totals = DB::query()->fromSub((clone $query)->reorder(), 'inventory')
            ->selectRaw('count(*) as categories, sum(titles) as titles, sum(copies) as copies, sum(damaged) as damaged, sum(lost) as lost')
            ->first();

        $rows = $this->rows($query, $perPage, fn ($row): array => [
            '_resources' => [
                'code' => ['kind' => $byType ? 'collectionType' : 'ddc', 'record' => ['id' => $row->id]],
                'name' => ['kind' => $byType ? 'collectionType' : 'ddc', 'record' => ['id' => $row->id]],
                'titles' => ['href' => route('books.index', [$foreignKey => $row->id])],
            ],
            'code' => $row->code,
            'name' => $row->name,
            'titles' => (int) $row->titles,
            'copies' => (int) $row->copies,
            'available' => (int) $row->available,
            'borrowed' => (int) $row->borrowed,
            'damaged' => (int) $row->damaged,
            'lost' => (int) $row->lost,
        ]);

        return [
            'columns' => [
                ['key' => 'code', 'label' => 'Kode'],
                ['key' => 'name', 'label' => $label],
                ['key' => 'titles', 'label' => 'Judul'],
                ['key' => 'copies', 'label' => 'Eksemplar'],
                ['key' => 'available', 'label' => 'Tersedia'],
                ['key' => 'borrowed', 'label' => 'Dipinjam'],
                ['key' => 'damaged', 'label' => 'Rusak'],
                ['key' => 'lost', 'label' => 'Hilang'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => $label, 'value' => (int) $totals->categories],
                ['label' => 'Judul', 'value' => (int) $totals->titles],
                ['label' => 'Eksemplar', 'value' => (int) $totals->copies],
                ['label' => 'Rusak / hilang', 'value' => (int) $totals->damaged + (int) $totals->lost],
            ],
            'total' => (int) $totals->categories,
        ];
    }

    /**
     * @return array{columns: array<int, array<string, string>>, rows: mixed, summary: array<int, array<string, mixed>>, total: int}
     */
    private function finesReport(CarbonInterface $from, CarbonInterface $to, ?int $perPage): array
    {
        $query = Fine::query()
            ->with(['borrower', 'loan:id,code'])
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('created_at');

        $summaryQuery = clone $query;

        $rows = $this->rows($query, $perPage, fn (Fine $fine): array => [
            '_resources' => [
                'member' => ['kind' => 'person', 'record' => $fine->borrower?->only(['id', 'role', 'role_label'])],
                'loan' => ['kind' => 'loan', 'record' => $fine->loan?->only('id')],
                'amount' => ['kind' => 'fine', 'record' => $fine->only('id')],
                'outstanding' => ['kind' => 'fine', 'record' => $fine->only('id')],
            ],
            'created_at' => formatTanggal($fine->created_at, 'short'),
            'member' => $fine->borrower?->name ?? '—',
            'loan' => $fine->loan?->code ?? '—',
            'type' => $fine->type->label(),
            'amount' => formatRupiah($fine->amount),
            'paid' => formatRupiah($fine->paid_amount),
            'outstanding' => formatRupiah($fine->outstanding()),
            'status' => $fine->statusLabel(),
        ]);

        $totals = $summaryQuery->reorder()->toBase()
            ->selectRaw('count(*) as total, sum(amount) as amount, sum(paid_amount) as paid, sum(case when amount > paid_amount then amount - paid_amount else 0 end) as outstanding')
            ->first();

        return [
            'columns' => [
                ['key' => 'created_at', 'label' => 'Tanggal'],
                ['key' => 'member', 'label' => 'Anggota'],
                ['key' => 'loan', 'label' => 'Pinjaman'],
                ['key' => 'type', 'label' => 'Jenis'],
                ['key' => 'amount', 'label' => 'Denda'],
                ['key' => 'paid', 'label' => 'Dibayar'],
                ['key' => 'outstanding', 'label' => 'Sisa'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Catatan denda', 'value' => (int) $totals->total],
                ['label' => 'Total denda', 'value' => formatRupiah((int) $totals->amount)],
                ['label' => 'Dibayar', 'value' => formatRupiah((int) $totals->paid)],
                ['label' => 'Sisa', 'value' => formatRupiah((int) $totals->outstanding)],
            ],
            'total' => (int) $totals->total,
        ];
    }

    /**
     * @return array{columns: array<int, array<string, string>>, rows: mixed, summary: array<int, array<string, mixed>>, total: int}
     */
    private function problemCopiesReport(?int $perPage): array
    {
        $query = BookCopy::query()
            ->with('book:id,title')
            ->whereIn('status', [CopyStatus::Rusak->value, CopyStatus::Hilang->value])
            ->orderBy('inventory_code');

        $damaged = (clone $query)->where('status', CopyStatus::Rusak->value)->count();
        $lost = (clone $query)->where('status', CopyStatus::Hilang->value)->count();
        $rows = $this->rows($query, $perPage, fn (BookCopy $copy): array => [
            '_resources' => [
                'inventory_code' => ['kind' => 'copy', 'record' => $copy->only('inventory_code')],
                'title' => ['kind' => 'book', 'record' => $copy->book?->only('id')],
            ],
            'inventory_code' => $copy->inventory_code,
            'title' => $copy->book?->title ?? '—',
            'shelf_location' => $copy->shelf_location ?: '—',
            'status' => $copy->status_label,
            'price' => $copy->price ? formatRupiah($copy->price) : '—',
            'condition_note' => $copy->condition_note ?: '—',
        ]);

        return [
            'columns' => [
                ['key' => 'inventory_code', 'label' => 'Kode'],
                ['key' => 'title', 'label' => 'Judul'],
                ['key' => 'shelf_location', 'label' => 'Rak'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'price', 'label' => 'Harga'],
                ['key' => 'condition_note', 'label' => 'Catatan'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Rusak', 'value' => $damaged],
                ['label' => 'Hilang', 'value' => $lost],
                ['label' => 'Total', 'value' => $damaged + $lost],
            ],
            'total' => $damaged + $lost,
        ];
    }

    /**
     * @return array<string, array{kind: string, record: array<string, mixed>|null}>
     */
    private function loanResources(Loan $loan): array
    {
        return [
            'code' => ['kind' => 'loan', 'record' => $loan->only('id')],
            'member' => ['kind' => 'person', 'record' => $loan->borrower?->only(['id', 'role', 'role_label'])],
            'title' => ['kind' => 'book', 'record' => $loan->copy?->book?->only('id')],
            'inventory_code' => ['kind' => 'copy', 'record' => $loan->copy?->only('inventory_code')],
        ];
    }

    /**
     * @return LengthAwarePaginator|array<int, array<string, mixed>>
     */
    private function rows(mixed $query, ?int $perPage, callable $map): mixed
    {
        if ($perPage === null) {
            return $query->get()->map(function ($model) use ($map): array {
                $row = $map($model);
                unset($row['_resources']);

                return $row;
            })->all();
        }

        return $query->paginate($perPage)->withQueryString()->through($map);
    }
}
