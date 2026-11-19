<?php

namespace App\Services;

/**
 * Menyusun HTML untuk laporan PDF (tanpa file Blade).
 *
 * @phpstan-type ReportPayload array{jenis:string,label:string,description:string,columns:array<int, array{key:string,label:string}>, rows:array<int, array<string, mixed>>, total:int, summary:array<int, array{label:string,value:mixed}>}
 */
class ReportPdf
{
    public function html(array $report, string $from, string $to): string
    {
        $school = e(setting('app.school', 'SMKN 1 Pogalan'));
        $appName = e(setting('app.name', config('app.name')));
        $headmaster = e((string) setting('app.headmaster', ''));
        $librarian = e((string) setting('app.librarian', ''));
        $period = e(formatTanggal($from, 'long').' – '.formatTanggal($to, 'long'));
        $printedAt = e(formatTanggal(now(), 'datetime'));
        $title = e($report['label']);
        $description = e($report['description']);

        $summary = '';

        foreach ($report['summary'] as $item) {
            $summary .= '<div class="summary-item"><span>'.e($item['label']).'</span><strong>'.e((string) $item['value']).'</strong></div>';
        }

        $head = '';
        foreach ($report['columns'] as $column) {
            $head .= '<th>'.e($column['label']).'</th>';
        }

        $body = '';

        foreach ($report['rows'] as $row) {
            $body .= '<tr>';
            foreach ($report['columns'] as $column) {
                $body .= '<td>'.e((string) ($row[$column['key']] ?? '')).'</td>';
            }
            $body .= '</tr>';
        }

        if ($body === '') {
            $body = '<tr><td colspan="'.count($report['columns']).'" class="empty">Tidak ada data pada periode ini.</td></tr>';
        }

        return <<<HTML
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="utf-8">
            <title>{$title}</title>
            <style>
                * { font-family: "DejaVu Sans", sans-serif; }
                body { font-size: 9px; color: #1f2937; margin: 0; }
                .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 12px; }
                .header .school { font-size: 13px; font-weight: bold; color: #1e3a8a; }
                .header .app { font-size: 9px; color: #475569; }
                h1 { font-size: 12px; margin: 8px 0 2px; }
                .meta { font-size: 8px; color: #64748b; }
                .summary { display: flex; gap: 8px; margin: 10px 0; }
                .summary-item { flex: 1; border: 1px solid #e2e8f0; border-radius: 4px; padding: 6px; }
                .summary-item span { display: block; font-size: 7px; color: #64748b; }
                .summary-item strong { font-size: 11px; }
                table { width: 100%; border-collapse: collapse; }
                th { background: #eff6ff; border: 1px solid #cbd5e1; padding: 4px; text-align: left; font-size: 8px; }
                td { border: 1px solid #e2e8f0; padding: 4px; }
                tr:nth-child(even) td { background: #f8fafc; }
                .empty { text-align: center; color: #94a3b8; }
                .footer { margin-top: 18px; font-size: 8px; color: #475569; }
                .signature { width: 100%; margin-top: 22px; }
                .signature td { border: 0; text-align: center; padding-top: 26px; }
                .signature .name { font-weight: bold; text-decoration: underline; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="school">{$school}</div>
                <div class="app">{$appName}</div>
            </div>

            <h1>Laporan {$title}</h1>
            <div class="meta">{$description}</div>
            <div class="meta">Periode: {$period} &middot; Dicetak: {$printedAt} &middot; Total baris: {$report['total']}</div>

            <div class="summary">{$summary}</div>

            <table>
                <thead><tr>{$head}</tr></thead>
                <tbody>{$body}</tbody>
            </table>

            <table class="signature">
                <tr>
                    <td>Mengetahui,<br>Kepala Sekolah<div class="name">{$headmaster}</div></td>
                    <td>Petugas Perpustakaan<div class="name">{$librarian}</div></td>
                </tr>
            </table>

            <div class="footer">Dokumen dibuat otomatis oleh {$appName}.</div>
        </body>
        </html>
        HTML;
    }
}
