<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name'           => $this->nameRules($userId),
            'email'          => $this->emailRules($userId),
            'avatar'         => ['nullable', 'image', 'max:2048'],
            'cover_photo'    => ['nullable', 'image', 'max:5120'],
            'bio'            => ['nullable', 'string', 'max:1000'],
            'location'       => ['nullable', 'string', 'max:200'],
            'website'        => ['nullable', 'url', 'max:255'],
            'first_name'     => ['nullable', 'string', 'max:100'],
            'last_name'      => ['nullable', 'string', 'max:100'],
            'middle_name'    => ['nullable', 'string', 'max:100'],
            'birth_date'     => ['nullable', 'date_format:Y-m-d', 'before:today', 'after:1923-12-31'],
            'profession'     => ['nullable', 'string', 'max:100'],
            'workplace'      => ['nullable', 'string', 'max:200'],
            'marital_status' => ['nullable', 'string', 'in:single,in_relationship,engaged,married,divorced,widowed,complicated'],
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function nameRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'max:255',
            $userId === null
                ? Rule::unique(User::class, 'name')
                : Rule::unique(User::class, 'name')->ignore($userId),
        ];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }

}
