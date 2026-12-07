<?php

namespace App\Http\Requests;

use App\Models\Diocese;
use Illuminate\Validation\Rule;

class DioceseRequest extends OrganizationalUnitRequest
{
    public function authorize(): bool
    {
        $diocese = $this->route('diocese');

        return $diocese instanceof Diocese
            ? $this->user()->can('update', $diocese)
            : $this->user()->can('create', Diocese::class);
    }

    public function rules(): array
    {
        $diocese = $this->route('diocese');

        return array_merge($this->commonRules(), [
            // Unique among ALL dioceses, including soft-deleted ones.
            'name' => ['required', 'string', 'max:150', Rule::unique('dioceses', 'name')->ignore($diocese?->id)],
            // The registration code is assigned once at registration and is permanent.
            'code' => $diocese
                ? ['prohibited']
                : ['nullable', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9\-\/]*$/', Rule::unique('dioceses', 'code')],
        ]);
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'Namba hii ya usajili tayari imetumika na Dayosisi nyingine. Dayosisi husajiliwa mara moja tu.',
            'name.unique' => 'Dayosisi yenye jina hili tayari imesajiliwa.',
            'code.regex' => 'Namba ya usajili inaruhusu herufi, namba, "-" na "/" tu.',
            'code.prohibited' => 'Namba ya usajili wa Dayosisi haiwezi kubadilishwa baada ya usajili.',
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->filled('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }
}
