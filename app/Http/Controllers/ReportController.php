<?php

namespace App\Http\Controllers;

use App\Services\ReportPdf;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request): Response
    {
        [$jenis, $from, $to] = $this->criteria($request);

        $report = $this->reports->build($jenis, $from, $to);

        $rows = $report['rows'];
        $links = [];

        if ($rows instanceof LengthAwarePaginator) {
            $links = $rows->linkCollection()->toArray();
            $rows = $rows->items();
        }

        return Inertia::render('Reports/Index', [
            'jenis' => $report['jenis'],
            'label' => $report['label'],
            'description' => $report['description'],
            'columns' => $report['columns'],
            'rows' => $rows,
            'links' => $links,
            'summary' => $report['summary'],
            'total' => $report['total'],
            'types' => collect(ReportService::TYPES)
                ->map(fn (array $type, string $value): array => [
                    'value' => $value,
                    'label' => $type['label'],
                    'description' => $type['description'],
                ])
                ->values()
                ->all(),
            'filters' => [
                'jenis' => $jenis,
                'dari' => $from->toDateString(),
                'sampai' => $to->toDateString(),
            ],
        ]);
    }

    public function pdf(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        [$jenis, $from, $to] = $this->criteria($request);

        $report = $this->reports->build($jenis, $from, $to, null);
        $html = app(ReportPdf::class)->html($report, $from->toDateString(), $to->toDateString());

        $filename = sprintf('laporan-%s-%s-%s.pdf', $jenis, $from->toDateString(), $to->toDateString());

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    public function export(Request $request): StreamedResponse
    {
        [$jenis, $from, $to] = $this->criteria($request);

        $report = $this->reports->build($jenis, $from, $to, null);
        $columns = $report['columns'];

        $filename = sprintf('laporan-%s-%s-%s.csv', $jenis, $from->toDateString(), $to->toDateString());

        return response()->streamDownload(function () use ($report, $columns): void {
            $handle = fopen('php://output', 'w');

            // BOM agar Excel membaca UTF-8 dengan benar.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, array_column($columns, 'label'), ';');

            foreach ($report['rows'] as $row) {
                fputcsv($handle, array_map(fn (array $column) => $row[$column['key']] ?? '', $columns), ';');
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0: string, 1: Carbon, 2: Carbon}
     */
    private function criteria(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'jenis' => ['nullable', 'in:'.implode(',', array_keys(ReportService::TYPES))],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();

        $jenis = $data['jenis'] ?? 'sirkulasi';
        $from = isset($data['dari']) ? Carbon::parse($data['dari'])->startOfDay() : now()->startOfMonth();
        $to = isset($data['sampai']) ? Carbon::parse($data['sampai'])->endOfDay() : today()->endOfDay();

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages([
                'sampai' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
            ]);
        }

        return [$jenis, $from, $to];
    }
}
