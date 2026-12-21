<?php

declare(strict_types=1);

namespace AsimCreative\WhatsAppLink\Tests\Feature;

use AsimCreative\WhatsAppLink\Rules\WhatsAppNumber;
use AsimCreative\WhatsAppLink\Tests\TestCase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class ValidationRuleTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed, bool, bool}>
     */
    public static function values(): iterable
    {
        // value, valid for any number, valid for Pakistan only
        yield 'pk local' => ['0300-1234567', true, true];
        yield 'pk international' => ['+92 300 1234567', true, true];
        yield 'pk 0092' => ['0092 300 1234567', true, true];
        yield 'uk' => ['+44 7911 123456', true, false];
        yield 'us with 00' => ['001 415 555 2671', true, false];
        yield 'pk landline' => ['+92 21 3456 7890', true, false];
        yield 'too short' => ['0300 12345', false, false];
        yield 'no country code' => ['7911 123456', false, false];
        yield 'letters' => ['whatsapp me', false, false];
        yield 'integer' => [923001234567, true, true];
        yield 'array' => [['03001234567'], false, false];
        yield 'float' => [9.23, false, false];
    }

    #[Test]
    #[DataProvider('values')]
    public function the_rule_object_validates_numbers(mixed $value, bool $valid, bool $validPk): void
    {
        $this->assertSame($valid, Validator::make(['phone' => $value], ['phone' => new WhatsAppNumber])->passes());
        $this->assertSame($validPk, Validator::make(['phone' => $value], ['phone' => WhatsAppNumber::pakistan()])->passes());
        $this->assertSame($validPk, Validator::make(['phone' => $value], ['phone' => (new WhatsAppNumber)->pakistanOnly()])->passes());
    }

    #[Test]
    #[DataProvider('values')]
    public function the_string_rule_validates_numbers(mixed $value, bool $valid, bool $validPk): void
    {
        $this->assertSame($valid, Validator::make(['phone' => $value], ['phone' => 'whatsapp'])->passes());
        $this->assertSame($validPk, Validator::make(['phone' => $value], ['phone' => 'whatsapp:pk'])->passes());
    }

    #[Test]
    public function the_rule_object_has_a_helpful_message(): void
    {
        $validator = Validator::make(['phone' => '123'], ['phone' => new WhatsAppNumber]);

        $this->assertSame(
            'The phone must be a valid WhatsApp number, for example 0300 1234567 or +44 7911 123456.',
            $validator->errors()->first('phone'),
        );

        $validator = Validator::make(['phone' => '+44 7911 123456'], ['phone' => WhatsAppNumber::pakistan()]);

        $this->assertSame(
            'The phone must be a valid Pakistani mobile number, for example 0300 1234567.',
            $validator->errors()->first('phone'),
        );
    }

    #[Test]
    public function the_string_rule_has_the_same_messages(): void
    {
        $validator = Validator::make(['mobile_number' => '123'], ['mobile_number' => 'whatsapp']);
        $this->assertSame(
            'The mobile number must be a valid WhatsApp number, for example 0300 1234567 or +44 7911 123456.',
            $validator->errors()->first('mobile_number'),
        );

        $validator = Validator::make(['mobile_number' => '123'], ['mobile_number' => 'whatsapp:pk']);
        $this->assertSame(
            'The mobile number must be a valid Pakistani mobile number, for example 0300 1234567.',
            $validator->errors()->first('mobile_number'),
        );
    }

    #[Test]
    public function the_applications_validation_messages_take_precedence(): void
    {
        $this->app['translator']->addLines(['validation.whatsapp' => 'Sahi WhatsApp number likhein.'], 'en');

        $validator = Validator::make(['phone' => '123'], ['phone' => 'whatsapp']);

        $this->assertSame('Sahi WhatsApp number likhein.', $validator->errors()->first('phone'));
    }

    #[Test]
    public function custom_messages_also_win_for_the_pakistan_rule(): void
    {
        $validator = Validator::make(['phone' => '123'], ['phone' => 'whatsapp:pk'], ['phone.whatsapp' => 'Check the :attribute.']);
        $this->assertSame('Check the phone.', $validator->errors()->first('phone'));

        $this->app['translator']->addLines(['validation.whatsapp' => 'Sahi WhatsApp number likhein.'], 'en');
        $validator = Validator::make(['phone' => '123'], ['phone' => 'whatsapp:pk']);
        $this->assertSame('Sahi WhatsApp number likhein.', $validator->errors()->first('phone'));
    }

    #[Test]
    public function the_string_rule_follows_the_current_locale(): void
    {
        $this->app['translator']->addLines([
            'validation.whatsapp' => ':attribute: number durust nahin.',
            'validation.whatsapp_pk' => ':attribute: Pakistani number durust nahin.',
        ], 'ur', 'whatsapp');
        $message = fn (string $rule): string => Validator::make(['phone' => '123'], ['phone' => $rule])->errors()->first('phone');

        $this->assertStringStartsWith('The phone must be', $message('whatsapp'));

        // The locale changes after the validator was first used, as in a queue worker.
        $this->app->setLocale('ur');
        $this->assertSame('phone: number durust nahin.', $message('whatsapp'));
        $this->assertSame('phone: Pakistani number durust nahin.', $message('whatsapp:pk'));
    }

    #[Test]
    public function empty_values_are_left_to_required_and_nullable(): void
    {
        $this->assertTrue(Validator::make(['phone' => null], ['phone' => ['nullable', new WhatsAppNumber]])->passes());
        $this->assertTrue(Validator::make([], ['phone' => 'whatsapp'])->passes());
        $this->assertFalse(Validator::make(['phone' => ''], ['phone' => ['required', new WhatsAppNumber]])->passes());
    }
}
