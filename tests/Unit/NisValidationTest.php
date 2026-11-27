<?php

namespace Tests\Unit;

use App\Support\NisValidation;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class NisValidationTest extends TestCase
{
    public function test_nis_number_requires_strictly_5_numeric_digits(): void
    {
        foreach (['00000', '10001', '54321', '99999'] as $valid) {
            $v = Validator::make(['username' => $valid], ['username' => NisValidation::nisNumberRules()]);
            $this->assertFalse($v->fails(), "Expected {$valid} to pass 5-digit NIS validation.");
        }

        foreach (['', '1234', '123456', '1234a', 'NIS01', 'NIS/DFU/0001', 'admin@nis.gov.ng', '12 345', '-1234'] as $invalid) {
            $v = Validator::make(['username' => $invalid], ['username' => NisValidation::nisNumberRules()]);
            $this->assertTrue($v->fails(), "Expected '{$invalid}' to fail 5-digit NIS validation.");
        }
    }

    public function test_password_requires_min_6_chars_with_letter_number_and_special_char(): void
    {
        foreach (['a1!bcd', 'Pass9#', 'Nis@26', 'StrongPass#2026!'] as $valid) {
            $v = Validator::make(
                ['password' => $valid, 'password_confirmation' => $valid],
                ['password' => NisValidation::passwordRules(confirmed: true)]
            );
            $this->assertFalse($v->fails(), "Expected '{$valid}' to satisfy password policy.");
        }

        foreach ([
            'a1!bc',     // too short (5 chars)
            'abcdef!',   // missing number
            '123456!',   // missing letter
            'Abc123',    // missing special character
            '123456',    // numbers only
            'abcdef',    // letters only
        ] as $invalid) {
            $v = Validator::make(
                ['password' => $invalid, 'password_confirmation' => $invalid],
                ['password' => NisValidation::passwordRules(confirmed: true)]
            );
            $this->assertTrue($v->fails(), "Expected '{$invalid}' to fail password policy.");
        }
    }

    public function test_totp_code_requires_strictly_6_digits(): void
    {
        $this->assertFalse(Validator::make(['code' => '012345'], ['code' => NisValidation::totpCodeRules()])->fails());
        $this->assertTrue(Validator::make(['code' => '12345'], ['code' => NisValidation::totpCodeRules()])->fails());
        $this->assertTrue(Validator::make(['code' => '12345a'], ['code' => NisValidation::totpCodeRules()])->fails());
        $this->assertTrue(Validator::make(['code' => '1234567'], ['code' => NisValidation::totpCodeRules()])->fails());
    }

    public function test_phone_rules_allow_only_numeric_phone_values(): void
    {
        foreach (['08012345678', '+2348012345678', '1234567'] as $valid) {
            $this->assertFalse(Validator::make(['phone' => $valid], ['phone' => NisValidation::phoneRules()])->fails());
        }

        foreach (['abc1234567', '080-CALL-NIS', '123', '+234abc8901'] as $invalid) {
            $this->assertTrue(Validator::make(['phone' => $invalid], ['phone' => NisValidation::phoneRules()])->fails());
        }
    }
}
