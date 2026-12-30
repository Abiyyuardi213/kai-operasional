<?php

namespace App\Http\Requests;

use App\Models\Lintas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLintasRequest extends FormRequest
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
        /** @var Lintas $lintas */
        $lintas = $this->route('lintas');

        return [
            'daop_id' => ['required', Rule::exists('daops', 'id')],
            'code' => ['required', 'string', 'max:30', Rule::unique('lintas', 'code')->ignore($lintas->id)],
            'name' => ['required', 'string', 'max:200'],
            'track_type' => ['required', 'string', Rule::in(array_keys(Lintas::TRACK_TYPES))],
            'length_km' => ['nullable', 'numeric', 'min:0', 'max:9999.999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
