<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Reports\ReportExporter;
use App\Reports\ReportQuery;
use App\Reports\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /api/v1/reports/{type}?vehicle=&from=YYYY-MM-DD&to=YYYY-MM-DD&format=json|xlsx|pdf
 * type = daily | monthly | distance | overspeed | idle | trips
 * Only the caller's own company's vehicles; another company's vehicle id answers 404.
 */
class ReportController extends Controller
{
    public function show(Request $request, string $type, ReportService $reports, ReportExporter $exporter): Response
    {
        Gate::authorize('viewAny', Vehicle::class);
        abort_unless(isset(ReportService::TYPES[$type]), 404);
        $request->validate(['format' => ['nullable', 'in:json,xlsx,pdf']]);

        $company = $request->user()->company;
        $query = ReportQuery::fromRequest($request, $company, $type);
        $report = $reports->run($type, $query->vehicles, $query->from, $query->to, $query->tz);

        return match ($request->query('format', 'json')) {
            'xlsx' => $exporter->xlsx($report, $query->meta($company), $query->tz),
            'pdf' => $exporter->pdf($report, $query->meta($company), $query->tz),
            default => response()->json([
                'filters' => [
                    'vehicle' => $query->vehicle?->uid,
                    'from' => $query->from->toDateString(),
                    'to' => $query->to->toDateString(),
                    'timezone' => $query->tz,
                ],
                // Times are unix seconds (UTC); durations are seconds; distances km; speeds km/h
                'report' => $report->toArray(),
            ]),
        };
    }
}
