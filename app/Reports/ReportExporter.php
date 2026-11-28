<?php

namespace App\Reports;

use App\Branding\Branding;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sends a report as an Excel file (.xlsx) or a PDF.
 *
 * PDF uses the barryvdh/laravel-dompdf package (composer require barryvdh/laravel-dompdf).
 * Without it, the same page opens as a printable web page instead – use the browser's
 * "Print → Save as PDF".
 */
class ReportExporter
{
    public function __construct(private Branding $branding) {}

    /** Lines printed under the title in Excel and PDF. */
    public function info(ReportResult $report, array $meta): array
    {
        $lines = [
            'Company: '.$meta['company'],
            'Period: '.$meta['period'],
            'Vehicles: '.$meta['vehicles'],
            'Generated: '.$meta['generated'].' · '.$this->branding->name(),
        ];
        if ($report->hasSimulated) {
            $lines[] = 'NOTICE: this report contains SIMULATED demo GPS data (column "Data"). It is not real vehicle data.';
        }
        if ($report->truncated) {
            $lines[] = 'Only the first '.ReportService::MAX_ROWS.' rows are included. Choose a shorter period or one vehicle.';
        }
        foreach ($report->notes as $note) {
            $lines[] = $note;
        }

        return $lines;
    }

    public function xlsx(ReportResult $report, array $meta, string $tz): BinaryFileResponse
    {
        $fmt = new ReportFormatter($tz);
        $headers = array_map(fn ($c) => ReportFormatter::excelHeader($c), $report->columns);
        $rows = array_map(fn ($row) => array_map(fn ($c) => $fmt->excel($c, $row[$c['key']] ?? null), $report->columns), $report->rows);
        $totals = $report->totals
            ? array_map(fn ($c) => $fmt->excel($c, $report->totals[$c['key']] ?? null), $report->columns)
            : null;

        $path = tempnam(sys_get_temp_dir(), 'tp-report-');
        (new XlsxWriter)->write($path, $report->title, $report->title, $this->info($report, $meta), $headers, $rows, $totals);

        return response()->download($path, $this->filename($report, $meta, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function pdf(ReportResult $report, array $meta, string $tz): Response
    {
        $data = [
            'report' => $report,
            'meta' => $meta,
            'info' => $this->info($report, $meta),
            'fmt' => new ReportFormatter($tz),
            // Branding: the company's own logo if it has one, else the portal logo (embedded in the PDF)
            'brandName' => $this->branding->name(),
            'brandColor' => $this->branding->printColor(),
            'brandLogo' => $this->branding->dataUri($meta['company_logo'] ?? null) ?? $this->branding->dataUri($this->branding->get('logo')),
        ];

        $pdfClass = '\\Barryvdh\\DomPDF\\Facade\\Pdf';
        if (class_exists($pdfClass)) {
            return $pdfClass::loadView('reports.pdf', $data + ['printable' => false])
                ->setPaper('a4', count($report->columns) > 7 ? 'landscape' : 'portrait')
                ->download($this->filename($report, $meta, 'pdf'));
        }

        // Fallback: printable page (no PDF package installed)
        return response()->view('reports.pdf', $data + ['printable' => true]);
    }

    public function filename(ReportResult $report, array $meta, string $ext): string
    {
        return Str::slug($meta['company_short'] ?? 'trackpro').'-'.$report->type.'-report-'.$meta['from'].'-to-'.$meta['to'].'.'.$ext;
    }
}
