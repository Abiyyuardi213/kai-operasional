<?php

namespace App\Http\Requests;

use App\Models\Station;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->role?->hasPermission('master.manage');
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Station $station */
        $station = $this->route('station');

        return [
            'code' => ['required', 'string', 'max:10', 'alpha_num', Rule::unique('stations', 'code')->ignore($station->id)],
            'name' => ['required', 'string', 'max:150'],
            'daop_id' => ['nullable', Rule::exists('daops', 'id')],
            'lintas_id' => ['nullable', Rule::exists('lintas', 'id')],
            'km_position' => ['nullable', 'numeric', 'min:0', 'max:9999.999'],
            'elevation_m' => ['nullable', 'integer', 'min:-50', 'max:3000'],
            'station_class' => ['nullable', 'string', Rule::in(array_keys(Station::STATION_CLASSES))],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
