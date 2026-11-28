<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Reports\ReportExporter;
use App\Reports\ReportFormatter;
use App\Reports\ReportQuery;
use App\Reports\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Company users: reports for their own vehicles, filterable by vehicle and date,
 * with Excel and PDF export. Every user role may view reports.
 */
class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        Gate::authorize('viewAny', Vehicle::class);
        $company = $request->user()->company;
        $tz = $company->timezone ?: 'UTC';

        $query = null;
        $report = null;
        $errors = [];
        if ($request->filled('type')) {
            try {
                $query = ReportQuery::fromRequest($request, $company);
                $report = $reports->run($query->type, $query->vehicles, $query->from, $query->to, $query->tz);
            } catch (ValidationException $e) {
                $errors = $e->errors();   // shown on this page (a redirect could loop back to the same address)
            }
        }

        return view('client.reports.index', [
            'area' => 'client',
            'types' => ReportService::TYPES,
            'vehicles' => Vehicle::orderBy('registration_no')->get(['id', 'uid', 'registration_no', 'name']),
            'query' => $query,
            'report' => $report,
            'meta' => $query?->meta($company),
            'fmt' => new ReportFormatter($tz),
            'today' => now($tz)->toDateString(),
            'tz' => $tz,
        ])->withErrors($errors);
    }

    /** /app/reports/export/{format}?type=…&vehicle=…&from=…&to=…   format = xlsx | pdf */
    public function export(Request $request, string $format, ReportService $reports, ReportExporter $exporter): Response
    {
        Gate::authorize('viewAny', Vehicle::class);
        abort_unless(in_array($format, ['xlsx', 'pdf'], true), 404);

        $company = $request->user()->company;
        $query = ReportQuery::fromRequest($request, $company);
        $report = $reports->run($query->type, $query->vehicles, $query->from, $query->to, $query->tz);

        return $format === 'xlsx'
            ? $exporter->xlsx($report, $query->meta($company), $query->tz)
            : $exporter->pdf($report, $query->meta($company), $query->tz);
    }
}
