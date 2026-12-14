<?php

namespace Modules\School\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterSchoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * No `domain` field on purpose: the school's domain is the host being visited,
     * never something the visitor types.
     */
    public function rules(): array
    {
        return [
            'school_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'pan_number' => ['nullable', 'digits:9'],
            'registration_number' => ['nullable', 'string', 'max:50'],
            'principal_name' => ['nullable', 'string', 'max:255'],
            // B.S. runs up to 57 years ahead of A.D.
            'established_year' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 57)],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => self::emailRules(),
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return self::emailMessages() + [
            'logo.max' => 'The logo must be 2 MB or smaller.',
            'pan_number.digits' => 'Enter the 9-digit PAN number.',
            'established_year.*' => 'Enter a valid year in B.S., like 2055.',
        ];
    }

    /** Also used when sending the code, so nobody verifies an email that can't be registered. */
    public static function emailRules(): array
    {
        return ['required', 'email', 'max:255', 'unique:companies,email'];
    }

    public static function emailMessages(): array
    {
        return [
            'admin_email.required' => 'Enter your email first.',
            'admin_email.email' => 'Enter a valid email address.',
            'admin_email.unique' => 'This email is already used by another workspace.',
        ];
    }
}
