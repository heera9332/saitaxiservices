<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $account = $this->route('user');
        $presence = $account ? ['sometimes', 'required'] : ['required'];
        $roles = [UserRole::Admin, UserRole::Customer, UserRole::Driver];
        if ($account?->role === UserRole::Dispatcher) {
            $roles[] = UserRole::Dispatcher;
        }

        return [
            'name' => [...$presence, 'string', 'max:255'],
            'email' => [...$presence, 'email', 'max:255', Rule::unique('users')->ignore($account)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => [...$presence, Rule::enum(UserRole::class)->only($this->user()->is($account) ? [UserRole::Admin] : $roles)],
            'password' => [$account ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
        ];
    }
}
