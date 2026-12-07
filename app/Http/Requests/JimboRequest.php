<?php

namespace App\Http\Requests;

use App\Models\Diocese;
use App\Models\Jimbo;
use Illuminate\Validation\Rule;

/**
 * POST /dioceses/{diocese}/majimbo  (register)   - parent comes from the URL,
 * PUT  /majimbo/{jimbo}             (update)     - parent cannot be changed here
 *                                                  (use the transfer workflow).
 */
class JimboRequest extends OrganizationalUnitRequest
{
    public function authorize(): bool
    {
        $jimbo = $this->route('jimbo');
        if ($jimbo instanceof Jimbo) {
            return $this->user()->can('update', $jimbo);
        }

        $diocese = $this->route('diocese');

        return $diocese instanceof Diocese && $this->user()->can('createJimbo', $diocese);
    }

    public function rules(): array
    {
        $jimbo = $this->route('jimbo');
        $dioceseId = $jimbo instanceof Jimbo ? $jimbo->diocese_id : $this->route('diocese')?->id;

        return array_merge($this->commonRules(), [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('majimbo', 'name')
                    ->where('diocese_id', $dioceseId)
                    ->whereNull('deleted_at')
                    ->ignore($jimbo?->id),
            ],
            'code' => ['prohibited'], // generated automatically
        ]);
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Jimbo lenye jina hili tayari limesajiliwa katika Dayosisi hii.',
            'code.prohibited' => 'Namba ya Jimbo hutolewa na mfumo moja kwa moja.',
        ];
    }
}
