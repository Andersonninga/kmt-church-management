<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Shared validation for Diocese / Jimbo / Tawi registration and update.
 */
abstract class OrganizationalUnitRequest extends FormRequest
{
    private const PHONE = 'regex:/^[0-9+\s\-()]{7,30}$/';

    /** Fields that are not unit attributes. */
    private const NON_ATTRIBUTE_FIELDS = [
        'code', 'registration_document', 'document_type', 'document_title',
        'admin_name', 'admin_title', 'admin_email', 'admin_password', 'admin_password_confirmation',
    ];

    protected function commonRules(): array
    {
        return [
            'location' => ['nullable', 'string', 'max:255'],
            'region' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'physical_address' => ['nullable', 'string', 'max:500'],
            'postal_address' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30', self::PHONE],
            'email' => ['nullable', 'email', 'max:150'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'leader_name' => ['nullable', 'string', 'max:150'],
            'leader_title' => ['nullable', 'string', 'max:100'],
            'leader_phone' => ['nullable', 'string', 'max:30', self::PHONE],
            'leader_email' => ['nullable', 'email', 'max:150'],
            'registration_date' => ['required', 'date', 'before_or_equal:today'],

            'registration_document' => ['nullable', 'file', 'mimes:'.config('kmt.document_mimes'), 'max:'.config('kmt.document_max_kb')],
            'document_type' => ['nullable', 'required_with:registration_document', Rule::in(array_keys(config('kmt.document_types')))],
            'document_title' => ['nullable', 'string', 'max:150'],

            // Optional login account created alongside the unit
            'admin_name' => ['nullable', 'required_with:admin_email', 'string', 'max:150'],
            'admin_title' => ['nullable', 'string', 'max:120'],
            'admin_email' => ['nullable', 'required_with:admin_password', 'email', 'max:150', Rule::unique('users', 'email')],
            'admin_password' => ['nullable', 'required_with:admin_email', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    /** Validated attributes that belong on the unit model. */
    public function unitData(): array
    {
        return Arr::except($this->validated(), self::NON_ATTRIBUTE_FIELDS);
    }

    public function adminAccountData(): ?array
    {
        if (! $this->filled('admin_email')) {
            return null;
        }

        return [
            'name' => $this->validated('admin_name'),
            'title' => $this->validated('admin_title'),
            'email' => strtolower(trim((string) $this->validated('admin_email'))),
            'password' => $this->validated('admin_password'),
        ];
    }

    public function documentMeta(): array
    {
        return [
            'document_type' => $this->validated('document_type') ?? 'other',
            'title' => $this->validated('document_title'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['email', 'leader_email', 'admin_email'] as $field) {
            if ($this->filled($field)) {
                $merge[$field] = strtolower(trim((string) $this->input($field)));
            }
        }
        foreach (['name', 'region', 'district'] as $field) {
            if ($this->filled($field)) {
                $merge[$field] = preg_replace('/\s+/', ' ', trim((string) $this->input($field)));
            }
        }
        $this->merge($merge);
    }

    public function attributes(): array
    {
        return [
            'code' => 'namba ya usajili',
            'name' => 'jina rasmi',
            'location' => 'eneo la kijiografia',
            'region' => 'mkoa',
            'district' => 'wilaya',
            'physical_address' => 'anwani ya mahali',
            'postal_address' => 'sanduku la posta',
            'phone' => 'simu',
            'email' => 'barua pepe',
            'leader_name' => 'jina la kiongozi',
            'leader_title' => 'cheo cha kiongozi',
            'leader_phone' => 'simu ya kiongozi',
            'leader_email' => 'barua pepe ya kiongozi',
            'registration_date' => 'tarehe ya usajili',
            'registration_document' => 'hati ya usajili',
            'document_type' => 'aina ya hati',
            'admin_name' => 'jina la msimamizi',
            'admin_title' => 'cheo cha msimamizi',
            'admin_email' => 'barua pepe ya kuingia',
            'admin_password' => 'nenosiri la kuingia',
        ];
    }
}
