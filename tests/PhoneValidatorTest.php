<?php

declare(strict_types=1);

namespace Componenta\Stdlib\Tests;

use Componenta\Stdlib\Phone;
use Componenta\Stdlib\PhoneValidationError;
use Componenta\Stdlib\PhoneValidator;

it('accepts valid raw numbers with the appropriate region policy', function (string $value, ?string $region): void {
    expect(PhoneValidator::validate($value, $region))->toBeNull();
})->with([
    'international' => ['+14155552671', null],
    'national' => ['(415) 555-2671', 'US'],
    'lowercase region with national number' => ['(415) 555-2671', 'us'],
    'explicit region' => ['+14155552671', 'US'],
    'lowercase region with international number' => ['+14155552671', 'us'],
    'non-geographic international' => ['+80012345678', null],
    'extensions are allowed by the raw numbering-plan check' => ['+1 415 555 2671 ext 123', null],
]);

it('distinguishes parse failure from a parsed but invalid number', function (): void {
    $parseFailure = PhoneValidator::validate('not-a-phone');
    $invalidNumber = PhoneValidator::validate('+1415555');
    $missingRegion = PhoneValidator::validate('(415) 555-2671');

    expect($parseFailure?->reason)->toBe(PhoneValidationError::InvalidNumber)
        ->and($parseFailure?->parseError)->toBeString()
        ->and($parseFailure?->actualRegion)->toBeNull()
        ->and($invalidNumber?->reason)->toBe(PhoneValidationError::InvalidNumber)
        ->and($invalidNumber?->parseError)->toBeNull()
        ->and($missingRegion?->reason)->toBe(PhoneValidationError::InvalidNumber)
        ->and($missingRegion?->parseError)->toBeString();
});

it('reports the actual region for valid numbers from another region', function (): void {
    $failure = PhoneValidator::validate('+14155552671', 'GB');
    $nonGeographic = PhoneValidator::validate('+80012345678', 'US');

    expect($failure?->reason)->toBe(PhoneValidationError::InvalidRegion)
        ->and($failure?->actualRegion)->toBe('US')
        ->and($failure?->parseError)->toBeNull()
        ->and($nonGeographic?->reason)->toBe(PhoneValidationError::InvalidRegion)
        ->and($nonGeographic?->actualRegion)->toBe('001');
});

it('keeps region enforcement and extension handling distinct from value-object creation', function (): void {
    expect(Phone::tryCreate('+14155552671', 'GB')?->detectedRegion())->toBe('US')
        ->and(PhoneValidator::validate('+14155552671', 'GB')?->reason)->toBe(PhoneValidationError::InvalidRegion)
        ->and(PhoneValidator::validate('+1 415 555 2671 ext 123'))->toBeNull()
        ->and(Phone::tryCreate('+1 415 555 2671 ext 123'))->toBeNull();
});
