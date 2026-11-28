<?php

namespace App\Reports;

use Illuminate\Support\Carbon;

/**
 * Turns raw report values into text for the screen / PDF, or into Excel cell values.
 * Times are shown in the company's time zone.
 */
class ReportFormatter
{
    public function __construct(private string $tz) {}

    public static function sourceLabel(?string $source): string
    {
        return match ($source) {
            'device' => 'Live GPS',
            'simulated' => 'Simulated',
            'mixed' => 'Partly simulated',
            'none', null => 'No data',
            default => 'Simulated',   // anything unknown is never shown as real GPS
        };
    }

    public static function duration(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);

        return $h > 0 ? sprintf('%d h %02d min', $h, $m) : sprintf('%d min', $m);
    }

    /** Text for the web page and the PDF. */
    public function display(array $column, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '–';
        }

        return match ($column['type']) {
            'km' => number_format((float) $value, 1).' km',
            'speed' => number_format((float) $value, 0).' km/h',
            'duration' => self::duration((int) $value),
            'int' => number_format((int) $value),
            'date' => is_numeric($value) ? (string) $value : Carbon::parse($value)->format('D d M Y'),
            'month' => preg_match('/^\d{4}-\d{2}$/', (string) $value) ? Carbon::createFromFormat('Y-m-d', $value.'-01')->format('F Y') : (string) $value,
            'datetime' => is_int($value) ? Carbon::createFromTimestamp($value, $this->tz)->format('d M Y, H:i') : (string) $value,
            'time' => is_int($value) ? Carbon::createFromTimestamp($value, $this->tz)->format('H:i') : (string) $value,
            'coords' => is_array($value) ? number_format((float) $value[0], 5).', '.number_format((float) $value[1], 5) : (string) $value,
            'source' => self::sourceLabel((string) $value),
            default => (string) $value,
        };
    }

    /** Value for an Excel cell: numbers stay numbers (km, km/h, minutes) so Excel can calculate. */
    public function excel(array $column, mixed $value): string|int|float|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($column['type']) {
            'km', 'speed' => is_numeric($value) ? round((float) $value, 2) : (string) $value,
            'duration' => is_numeric($value) ? round(((int) $value) / 60, 1) : (string) $value,   // minutes
            'int' => is_numeric($value) ? (int) $value : (string) $value,
            'datetime' => is_int($value) ? Carbon::createFromTimestamp($value, $this->tz)->format('Y-m-d H:i') : (string) $value,
            'time' => is_int($value) ? Carbon::createFromTimestamp($value, $this->tz)->format('H:i') : (string) $value,
            'coords' => is_array($value) ? round((float) $value[0], 6).', '.round((float) $value[1], 6) : (string) $value,
            'source' => self::sourceLabel((string) $value),
            default => (string) $value,
        };
    }

    /** Column header for Excel, with the unit. */
    public static function excelHeader(array $column): string
    {
        return $column['label'].match ($column['type']) {
            'km' => ' (km)',
            'speed' => ' (km/h)',
            'duration' => ' (min)',
            default => '',
        };
    }

    public static function isNumeric(array $column): bool
    {
        return in_array($column['type'], ['km', 'speed', 'duration', 'int'], true);
    }
}
