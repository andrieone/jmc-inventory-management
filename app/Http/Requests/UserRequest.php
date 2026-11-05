<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => strtolower(trim((string) $this->input('username'))),
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The password is only required when creating a user; leaving it empty on update keeps the current one.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');
        $isCreating = $user === null;

        return [
            'role' => ['required', Rule::enum(Role::class)],
            'username' => ['required', 'string', 'min:8', 'max:100', 'regex:/^\S+$/', Rule::unique('users', 'username')->ignore($user)],
            'password' => [
                $isCreating ? 'required' : 'nullable',
                'string',
                'max:100',
                Password::min(8)->mixedCase()->numbers(),
            ],
            'name' => ['required', 'string', 'min:8', 'max:100'],
            'email' => ['required', 'string', 'min:8', 'max:100', 'email', Rule::unique('users', 'email')->ignore($user)],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.regex' => 'Username tidak boleh mengandung spasi.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'role' => 'role',
            'username' => 'username',
            'password' => 'password',
            'name' => 'nama',
            'email' => 'email',
        ];
    }
}
