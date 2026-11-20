<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Models\BookCopy;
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
            'label' => 'Inventaris per kategori',
            'description' => 'Rekap judul dan eksemplar beserta statusnya.',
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
            'inventaris' => $this->inventoryReport(),
            'denda' => $this->finesReport($from, $to, $perPage),
            'eksemplar-bermasalah' => $this->problemCopiesReport(),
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
            ->with(['user:id,name,username,nis_nip', 'copy:id,inventory_code,book_id', 'copy.book:id,title'])
            ->whereBetween('borrowed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('borrowed_at');

        $summaryQuery = clone $query;

        $rows = $this->rows($query, $perPage, fn (Loan $loan): array => [
            'code' => $loan->code,
            'borrowed_at' => formatTanggal($loan->borrowed_at, 'short'),
            'member' => $loan->user?->name ?? '—',
            'nis_nip' => $loan->user?->nis_nip ?: ($loan->user?->username ?? '—'),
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
            ->with(['user:id,name,username,nis_nip,class_id', 'user.classroom:id,name', 'copy:id,inventory_code,book_id', 'copy.book:id,title'])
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
                'code' => $loan->code,
                'member' => $loan->user?->name ?? '—',
                'classroom' => $loan->user?->classroom?->name ?? '—',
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
        $query = DB::table('loans')
            ->join('book_copies', 'loans.book_copy_id', '=', 'book_copies.id')
            ->join('books', 'book_copies.book_id', '=', 'books.id')
            ->leftJoin('book_author', 'book_author.book_id', '=', 'books.id')
            ->leftJoin('authors', 'authors.id', '=', 'book_author.author_id')
            ->whereNull('books.deleted_at')
            ->whereBetween('loans.borrowed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->groupBy('books.id', 'books.title')
            ->selectRaw("books.title as title, group_concat(authors.name, '; ') as author, count(*) as total")
            ->orderByDesc('total');

        $total = (int) DB::query()->fromSub($query, 'r')->sum('r.total');

        $rows = $this->rows($query, $perPage, fn ($row): array => [
            'title' => $row->title,
            'author' => $row->author ?: '—',
            'total' => $row->total.' kali',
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
    private function inventoryReport(): array
    {
        $rows = DB::table('categories')
            ->leftJoin('books', function ($join): void {
                $join->on('books.category_id', '=', 'categories.id')->whereNull('books.deleted_at');
            })
            ->leftJoin('book_copies', function ($join): void {
                $join->on('book_copies.book_id', '=', 'books.id')->whereNull('book_copies.deleted_at');
            })
            ->groupBy('categories.id', 'categories.code', 'categories.name')
            ->selectRaw("categories.code as code, categories.name as name,
                count(distinct books.id) as titles,
                count(book_copies.id) as copies,
                sum(case when book_copies.status = 'tersedia' then 1 else 0 end) as available,
                sum(case when book_copies.status = 'dipinjam' then 1 else 0 end) as borrowed,
                sum(case when book_copies.status = 'rusak' then 1 else 0 end) as damaged,
                sum(case when book_copies.status = 'hilang' then 1 else 0 end) as lost")
            ->orderBy('categories.code')
            ->get();

        $mapped = $rows->map(fn ($row): array => [
            'code' => $row->code,
            'name' => $row->name,
            'titles' => (int) $row->titles,
            'copies' => (int) $row->copies,
            'available' => (int) $row->available,
            'borrowed' => (int) $row->borrowed,
            'damaged' => (int) $row->damaged,
            'lost' => (int) $row->lost,
        ])->all();

        return [
            'columns' => [
                ['key' => 'code', 'label' => 'Kode'],
                ['key' => 'name', 'label' => 'Kategori'],
                ['key' => 'titles', 'label' => 'Judul'],
                ['key' => 'copies', 'label' => 'Eksemplar'],
                ['key' => 'available', 'label' => 'Tersedia'],
                ['key' => 'borrowed', 'label' => 'Dipinjam'],
                ['key' => 'damaged', 'label' => 'Rusak'],
                ['key' => 'lost', 'label' => 'Hilang'],
            ],
            'rows' => $mapped,
            'summary' => [
                ['label' => 'Kategori', 'value' => count($mapped)],
                ['label' => 'Judul', 'value' => array_sum(array_column($mapped, 'titles'))],
                ['label' => 'Eksemplar', 'value' => array_sum(array_column($mapped, 'copies'))],
                ['label' => 'Rusak / hilang', 'value' => array_sum(array_column($mapped, 'damaged')) + array_sum(array_column($mapped, 'lost'))],
            ],
            'total' => count($mapped),
        ];
    }

    /**
     * @return array{columns: array<int, array<string, string>>, rows: mixed, summary: array<int, array<string, mixed>>, total: int}
     */
    private function finesReport(CarbonInterface $from, CarbonInterface $to, ?int $perPage): array
    {
        $query = Fine::query()
            ->with(['user:id,name,username,nis_nip', 'loan:id,code'])
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('created_at');

        $summaryQuery = clone $query;

        $rows = $this->rows($query, $perPage, fn (Fine $fine): array => [
            'created_at' => formatTanggal($fine->created_at, 'short'),
            'member' => $fine->user?->name ?? '—',
            'loan' => $fine->loan?->code ?? '—',
            'type' => $fine->type->label(),
            'amount' => formatRupiah($fine->amount),
            'paid' => formatRupiah($fine->paid_amount),
            'outstanding' => formatRupiah($fine->outstanding()),
            'status' => $fine->statusLabel(),
        ]);

        $all = $summaryQuery->get();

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
                ['label' => 'Catatan denda', 'value' => $all->count()],
                ['label' => 'Total denda', 'value' => formatRupiah((int) $all->sum('amount'))],
                ['label' => 'Dibayar', 'value' => formatRupiah((int) $all->sum('paid_amount'))],
                ['label' => 'Sisa', 'value' => formatRupiah((int) $all->sum(fn (Fine $fine) => $fine->outstanding()))],
            ],
            'total' => $all->count(),
        ];
    }

    /**
     * @return array{columns: array<int, array<string, string>>, rows: mixed, summary: array<int, array<string, mixed>>, total: int}
     */
    private function problemCopiesReport(): array
    {
        $copies = BookCopy::query()
            ->with('book:id,title')
            ->whereIn('status', [CopyStatus::Rusak->value, CopyStatus::Hilang->value])
            ->orderBy('inventory_code')
            ->get();

        $rows = $copies->map(fn (BookCopy $copy): array => [
            'inventory_code' => $copy->inventory_code,
            'title' => $copy->book?->title ?? '—',
            'shelf_location' => $copy->shelf_location ?: '—',
            'status' => $copy->status_label,
            'price' => $copy->price ? formatRupiah($copy->price) : '—',
            'condition_note' => $copy->condition_note ?: '—',
        ])->all();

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
                ['label' => 'Rusak', 'value' => $copies->where('status', CopyStatus::Rusak)->count()],
                ['label' => 'Hilang', 'value' => $copies->where('status', CopyStatus::Hilang)->count()],
                ['label' => 'Total', 'value' => $copies->count()],
            ],
            'total' => $copies->count(),
        ];
    }

    /**
     * @return LengthAwarePaginator|array<int, array<string, mixed>>
     */
    private function rows(mixed $query, ?int $perPage, callable $map): mixed
    {
        if ($perPage === null) {
            return $query->get()->map($map)->all();
        }

        return $query->paginate($perPage)->withQueryString()->through($map);
    }
}
