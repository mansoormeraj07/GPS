<?php

namespace App\Reports;

/**
 * The output of one report, before it is turned into a web table, Excel or PDF.
 *
 * columns: [['key' => 'distance_km', 'label' => 'Distance', 'type' => 'km'], ...]
 *          types: text | date | month | datetime | km | duration | speed | int | coords | source
 * rows:    [['distance_km' => 12.5, ...], ...]   raw values (seconds, unix times, km)
 */
class ReportResult
{
    public function __construct(
        public string $type,
        public string $title,
        public array $columns,
        public array $rows,
        public ?array $totals = null,
        public bool $hasSimulated = false,
        public bool $truncated = false,
        public array $notes = [],
    ) {}

    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'title' => $this->title,
            'columns' => $this->columns,
            'rows' => $this->rows,
            'totals' => $this->totals,
            'contains_simulated_data' => $this->hasSimulated,
            'truncated' => $this->truncated,
            'notes' => $this->notes,
        ];
    }
}
