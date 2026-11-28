<?php

namespace App\Reports;

use App\Models\Company;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Reads and checks the report filters (type, vehicle, from, to) – same rules for the web page and the API.
 *
 *  - vehicle: empty = all vehicles of MY company; otherwise a vehicle uid. Vehicles are loaded
 *    through the company filter, so another company's vehicle answers 404.
 *  - from / to: dates (Y-m-d) in the company's time zone.
 *    Monthly report: up to 366 days. Other reports: up to 31 days.
 *  - The plan's history_days limits how far back reports can look.
 */
class ReportQuery
{
    public function __construct(
        public string $type,
        public Collection $vehicles,
        public ?Vehicle $vehicle,
        public Carbon $from,
        public Carbon $to,
        public string $tz,
    ) {}

    public static function fromRequest(Request $request, Company $company, ?string $type = null): self
    {
        $tz = $company->timezone ?: 'UTC';
        $data = $request->validate([
            'type' => [$type ? 'nullable' : 'required', Rule::in(array_keys(ReportService::TYPES))],
            'vehicle' => ['nullable', 'string', 'max:40'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $type ??= $data['type'];
        if (! isset(ReportService::TYPES[$type])) {
            throw ValidationException::withMessages(['type' => 'Unknown report type.']);
        }

        $today = now($tz)->startOfDay();
        $defaultFrom = $type === 'monthly' ? $today->copy()->startOfMonth() : $today->copy();
        $from = Carbon::parse($data['from'] ?? $defaultFrom->toDateString(), $tz)->startOfDay();
        $to = Carbon::parse($data['to'] ?? $today->toDateString(), $tz)->startOfDay();

        if ($to->lt($from)) {
            throw ValidationException::withMessages(['to' => 'The end date must be on or after the start date.']);
        }
        $maxDays = $type === 'monthly' ? 366 : (int) config('trackpro.reports.max_days', 31);
        if ((int) round($from->diffInDays($to)) + 1 > $maxDays) {
            throw ValidationException::withMessages(['to' => "This report covers at most {$maxDays} days. Please choose a shorter period."]);
        }
        if ($from->gt($today)) {
            throw ValidationException::withMessages(['from' => 'The start date cannot be in the future.']);
        }

        $historyDays = $company->currentSubscription?->plan?->history_days;
        if ($historyDays && $from->lt($today->copy()->subDays($historyDays))) {
            throw ValidationException::withMessages(['from' => "Your plan keeps {$historyDays} days of history. Please choose a later start date."]);
        }

        $vehicle = null;
        if (! empty($data['vehicle'])) {
            $vehicle = Vehicle::where('uid', $data['vehicle'])->firstOrFail();   // company-filtered: other company = 404
            $vehicles = collect([$vehicle]);
        } else {
            $vehicles = Vehicle::orderBy('registration_no')->get();
        }

        return new self($type, $vehicles, $vehicle, $from, $to, $tz);
    }

    /** Text shown on screen and in exports. */
    public function meta(Company $company): array
    {
        return [
            'company' => $company->name,
            'company_short' => $company->slug,
            'company_logo' => $company->logo_path,   // the company's own logo (branding), may be null
            'period' => $this->from->format('d M Y').' – '.$this->to->format('d M Y').' ('.$this->tz.')',
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'vehicles' => $this->vehicle ? $this->vehicle->registration_no : 'All vehicles ('.$this->vehicles->count().')',
            'generated' => now($this->tz)->format('d M Y, H:i'),
        ];
    }

    /** Query string to repeat the same report (export links). */
    public function params(): array
    {
        return array_filter([
            'type' => $this->type,
            'vehicle' => $this->vehicle?->uid,
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
        ]);
    }
}
