<?php

namespace App\Support;

use App\Models\SystemSetting;
use Illuminate\Validation\Rules\Password;

final class NisValidation
{
    public const NIS_NUMBER_REGEX = '/^[0-9]{5}$/';
    public const PHONE_REGEX = '/^\+?[0-9]{7,15}$/';
    public const TOTP_REGEX = '/^[0-9]{6}$/';
    public const MFA_CHALLENGE_REGEX = '/^([0-9]{6}|[A-Za-z0-9]{4}-[A-Za-z0-9]{4})$/';

    public static function passwordMinLength(): int
    {
        try {
            $configured = (int) SystemSetting::getValue(
                'password_min_length',
                config('nis.security.password_min_length', 6)
            );
        } catch (\Throwable) {
            $configured = (int) config('nis.security.password_min_length', 6);
        }

        return max(6, $configured);
    }

    /**
     * NIS Officer Username / Service Number: strictly 5 digits (0-9).
     *
     * @return array<int, string>
     */
    public static function nisNumberRules(bool $required = true, bool $unique = false): array
    {
        $rules = [$required ? 'required' : 'nullable', 'string', 'digits:5', 'regex:'.self::NIS_NUMBER_REGEX];

        if ($unique) {
            $rules[] = 'unique:users,service_number';
        }

        return $rules;
    }

    /**
     * Password policy: at least 6 characters containing a letter, a number, and a special character.
     *
     * @return array<int, mixed>
     */
    public static function passwordRules(bool $confirmed = true, bool $differentFromCurrent = false): array
    {
        $rules = ['required', 'string', 'max:200'];

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        if ($differentFromCurrent) {
            $rules[] = 'different:current_password';
        }

        $rules[] = Password::min(self::passwordMinLength())
            ->letters()
            ->numbers()
            ->symbols();

        return $rules;
    }

    /**
     * Phone number: digits only (optional leading + for international numbers), 7-15 digits.
     *
     * @return array<int, string>
     */
    public static function phoneRules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            'max:16',
            'regex:'.self::PHONE_REGEX,
        ];
    }

    /**
     * 6-digit Google Authenticator TOTP code.
     *
     * @return array<int, string>
     */
    public static function totpCodeRules(): array
    {
        return ['required', 'string', 'digits:6', 'regex:'.self::TOTP_REGEX];
    }

    /**
     * Google Authenticator 6-digit TOTP code OR one-time recovery code (XXXX-XXXX).
     *
     * @return array<int, string>
     */
    public static function mfaChallengeRules(): array
    {
        return ['required', 'string', 'regex:'.self::MFA_CHALLENGE_REGEX];
    }

    /**
     * Custom user-friendly validation messages for NIS numeric and password rules.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        $min = self::passwordMinLength();

        return [
            'username.digits' => 'NIS Service Number must be exactly 5 digits (0-9).',
            'username.regex' => 'NIS Service Number must contain only 5 numeric digits (0-9).',
            'service_number.digits' => 'NIS Service Number must be exactly 5 digits (0-9).',
            'service_number.regex' => 'NIS Service Number must contain only 5 numeric digits (0-9).',
            'handing_over_officer_service_no.digits' => 'Handing-over officer NIS Service Number must be exactly 5 digits (0-9).',
            'handing_over_officer_service_no.regex' => 'Handing-over officer NIS Service Number must contain only 5 numeric digits (0-9).',
            'code.digits' => 'Google Authenticator code must be exactly 6 numeric digits (0-9).',
            'code.regex' => 'Enter a valid 6-digit Google Authenticator code (or XXXX-XXXX recovery code).',
            'holder_phone.regex' => 'Phone number must contain only digits (7-15 digits, optional leading +).',
            'claimant_phone.regex' => 'Claimant phone number must contain only digits (7-15 digits, optional leading +).',
            'contact_phone.regex' => 'Contact phone number must contain only digits (7-15 digits, optional leading +).',
            'password.min' => "Password must be at least {$min} characters and include a letter, a number, and a special character.",
        ];
    }
}
