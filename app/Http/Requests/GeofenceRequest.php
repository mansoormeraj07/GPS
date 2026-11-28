<?php

namespace App\Http\Requests;

use App\Models\Geofence;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Add (POST) / edit (PUT/PATCH) a geofence of MY company.
 * When editing, a geofence of another company answers 404 before anything else.
 *
 * polygon may be sent as a JSON text (web form) or as an array (API): [[lat, lng], ...]
 */
class GeofenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! $this->isMethod('post') && ! Geofence::where('uid', (string) $this->route('geofence'))->exists()) {
            abort(404);   // company-filtered lookup
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $polygon = $this->input('polygon');
        if (is_string($polygon)) {
            $decoded = json_decode($polygon, true);
            $polygon = is_array($decoded) ? $decoded : ($polygon === '' ? null : 'invalid');
        }

        $this->merge([
            'polygon' => $polygon,
            'alert_on_enter' => $this->boolean('alert_on_enter'),
            'alert_on_exit' => $this->boolean('alert_on_exit'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    public function rules(): array
    {
        $circle = $this->input('type') === 'circle';

        return [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['circle', 'polygon'])],
            'center_lat' => [Rule::requiredIf($circle), 'nullable', 'numeric', 'between:-90,90'],
            'center_lng' => [Rule::requiredIf($circle), 'nullable', 'numeric', 'between:-180,180'],
            'radius_m' => [Rule::requiredIf($circle), 'nullable', 'integer', 'between:30,100000'],
            'polygon' => [Rule::requiredIf(! $circle), 'nullable', 'array', 'min:3', 'max:200'],
            'polygon.*' => ['array', 'size:2'],
            'polygon.*.0' => ['numeric', 'between:-90,90'],
            'polygon.*.1' => ['numeric', 'between:-180,180'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'alert_on_enter' => ['boolean'],
            'alert_on_exit' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'polygon.required' => 'Draw the area on the map (click at least 3 corners).',
            'polygon.array' => 'Draw the area on the map (click at least 3 corners).',
            'polygon.min' => 'A polygon needs at least 3 corners.',
            'center_lat.required' => 'Click on the map to place the circle.',
            'radius_m.between' => 'The radius must be between 30 m and 100 km.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($this->input('type') === 'polygon' && is_array($this->input('polygon')) && $this->area() > 5000) {
                $v->errors()->add('polygon', 'The area is too large (max. about 5,000 km²).');
            }
        }];
    }

    /** Only the fields of the chosen shape (the other shape's fields are cleared). */
    public function shape(): array
    {
        $d = $this->validated();
        $d['color'] = $d['color'] ?? '#2f7bff';

        if ($d['type'] === 'circle') {
            $d['polygon'] = null;
        } else {
            $d['polygon'] = array_map(fn ($p) => [round((float) $p[0], 7), round((float) $p[1], 7)], $d['polygon']);
            $d['center_lat'] = $d['center_lng'] = $d['radius_m'] = null;
        }

        return $d;
    }

    /** Rough area in km² (shoelace formula on a flat projection; good enough for a size check). */
    private function area(): float
    {
        $pts = $this->input('polygon');
        $lat0 = deg2rad((float) ($pts[0][0] ?? 0));
        $sum = 0.0;
        $n = count($pts);
        for ($i = 0; $i < $n; $i++) {
            [$y1, $x1] = [(float) $pts[$i][0] * 111.32, (float) $pts[$i][1] * 111.32 * cos($lat0)];
            [$y2, $x2] = [(float) $pts[($i + 1) % $n][0] * 111.32, (float) $pts[($i + 1) % $n][1] * 111.32 * cos($lat0)];
            $sum += $x1 * $y2 - $x2 * $y1;
        }

        return abs($sum) / 2;
    }
}
