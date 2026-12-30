<?php

namespace App\Http\Requests;

use App\Models\Daop;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDaopRequest extends FormRequest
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
        /** @var Daop $daop */
        $daop = $this->route('daop');

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('daops', 'code')->ignore($daop->id)],
            'name' => ['required', 'string', 'max:150'],
            'headquarters' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
