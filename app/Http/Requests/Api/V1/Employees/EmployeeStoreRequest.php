<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Employees;

use App\Http\Requests\Api\ApiBaseRequest;
use Illuminate\Validation\Rule;

final class EmployeeStoreRequest extends ApiBaseRequest
{
    protected function prepareForValidation(): void
    {
        $roles = array_values(array_filter(array_map('strval', (array) $this->input('roles', []))));
        $role = trim((string) $this->input('role', ''));

        if ($role === '' && $roles !== []) {
            $role = $roles[0];
        }
        if ($roles === [] && $role !== '') {
            $roles = [$role];
        }

        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'username' => filled($this->input('username')) ? trim((string) $this->input('username')) : null,
            'email' => is_string($this->input('email')) ? trim($this->input('email')) : $this->input('email'),
            'phone' => filled($this->input('phone')) ? trim((string) $this->input('phone')) : null,
            'role' => $role !== '' ? $role : null,
            'roles' => $roles,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:100', 'unique:employees,username'],
            'email' => ['required', 'email', 'max:255', 'unique:employees,email'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', 'max:50', Rule::exists('roles', 'name')->where('guard_name', 'employee')],
            'roles' => ['sometimes', 'array', 'min:1'],
            'roles.*' => ['string', 'max:50', Rule::exists('roles', 'name')->where('guard_name', 'employee')],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
