<?php

declare(strict_types=1);

namespace Componenta\Stdlib\Tests;

use Componenta\Stdlib\Phone;
use libphonenumber\PhoneNumberFormat;

it('normalizes valid phone numbers to E164', function (): void {
    $phone = Phone::create('(415) 555-2671', 'US');

    expect((string) $phone)->toBe('+14155552671')
        ->and($phone->value)->toBe('+14155552671')
        ->and($phone->countryCode())->toBe(1)
        ->and($phone->detectedRegion())->toBe('US')
        ->and($phone->format(PhoneNumberFormat::E164))->toBe('+14155552671');
});

it('rejects invalid phone numbers and offers nullable construction', function (): void {
    expect(fn () => Phone::create('123', 'US'))->toThrow(\InvalidArgumentException::class)
        ->and(Phone::tryCreate('123', 'US'))->toBeNull()
        ->and(Phone::isValid('(415) 555-2671', 'US'))->toBeTrue();
});

it('compares and masks normalized numbers', function (): void {
    $phone = Phone::fromE164('+14155552671');
    $same = Phone::create('+1 415 555 2671');

    expect($phone->equals($same))->toBeTrue()
        ->and($phone->masked())->toBe('+1******2671');
});


it('requires canonical E164 at the strict factory', function (string $number): void {
    expect(fn () => Phone::fromE164($number))->toThrow(\InvalidArgumentException::class);
})->with(['+1 415 555 2671', '4155552671', 'tel:+14155552671', '+14155552671 ext 123', "+14155552671\n"]);

it('rejects extensions instead of silently dropping them', function (): void {
    expect(Phone::tryCreate('+1 415 555 2671 ext 123'))->toBeNull()
        ->and(Phone::isValid('+1 415 555 2671 ext 123'))->toBeFalse();
});

it('does not expose non-geographic calling codes as ISO country codes', function (): void {
    $phone = Phone::fromE164('+80012345678');
    expect($phone->countryCode())->toBe(800)
        ->and($phone->detectedRegion())->toBeNull();
});

it('constructs canonical numbers with all derived representations available', function (): void {
    $number = Phone::fromE164('+14155552671');
    expect($number->value)->toBe('+14155552671')
        ->and($number->countryCode())->toBe(1)
        ->and($number->toRfc3966())->toBe('tel:+1-415-555-2671')
        ->and($number->equals(Phone::create('+1 415 555 2671')))->toBeTrue();
});

it('rejects control characters consistently in parsing and validation', function (string $input): void {
    expect(Phone::tryCreate($input))->toBeNull()
        ->and(Phone::isValid($input))->toBeFalse();
})->with(["\0+14155552671", "+14155552671\n", "+1415\t5552671"]);

it('formats for display while keeping the serialized E164 number stable', function (): void {
    $phone = Phone::create('(415) 555-2671', 'us');

    expect($phone->toNational())->toBe('(415) 555-2671')
        ->and($phone->toInternational())->toBe('+1 415-555-2671')
        ->and(json_encode($phone, JSON_THROW_ON_ERROR))->toBe('"+14155552671"');
});

it('rejects a blank phone number and preserves a parser failure when input cannot be parsed', function (): void {
    expect(fn () => Phone::create('  '))->toThrow(\InvalidArgumentException::class, 'Phone number cannot be empty.');

    try {
        Phone::create('not a phone number', 'US');
        throw new \LogicException('A parser failure was expected.');
    } catch (\InvalidArgumentException $failure) {
        expect($failure->getMessage())->toBe('Invalid phone number format.')
            ->and($failure->getPrevious())->toBeInstanceOf(\libphonenumber\NumberParseException::class);
    }
});
