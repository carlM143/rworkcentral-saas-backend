<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

class SuperAdminLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            // "Keep me signed in": a 30-day token instead of 12 hours
            'remember' => ['sometimes', 'boolean'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
