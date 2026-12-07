<?php

namespace App\Http\Requests;

use App\Models\Jimbo;
use App\Models\Tawi;
use Illuminate\Validation\Rule;

/**
 * POST /majimbo/{jimbo}/tawis  (register)
 * PUT  /tawis/{tawi}           (update - parent changes only via transfer workflow)
 */
class TawiRequest extends OrganizationalUnitRequest
{
    public function authorize(): bool
    {
        $tawi = $this->route('tawi');
        if ($tawi instanceof Tawi) {
            return $this->user()->can('update', $tawi);
        }

        $jimbo = $this->route('jimbo');

        return $jimbo instanceof Jimbo && $this->user()->can('createTawi', $jimbo);
    }

    public function rules(): array
    {
        $tawi = $this->route('tawi');
        $jimboId = $tawi instanceof Tawi ? $tawi->jimbo_id : $this->route('jimbo')?->id;

        return array_merge($this->commonRules(), [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('tawis', 'name')
                    ->where('jimbo_id', $jimboId)
                    ->whereNull('deleted_at')
                    ->ignore($tawi?->id),
            ],
            'code' => ['prohibited'], // generated automatically
        ]);
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Tawi lenye jina hili tayari limesajiliwa katika Jimbo hili.',
            'code.prohibited' => 'Namba ya usajili wa Tawi hutolewa na mfumo moja kwa moja.',
        ];
    }
}
