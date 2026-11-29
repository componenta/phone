<?php

declare(strict_types=1);

namespace Componenta\Stdlib;

/** Details of an unsuccessful raw phone-number validation. */
final readonly class PhoneValidationFailure
{
    private function __construct(
        public PhoneValidationError $reason,
        public ?string $actualRegion = null,
        public ?string $parseError = null,
    ) {}

    public static function invalidNumber(?string $parseError = null): self
    {
        return new self(PhoneValidationError::InvalidNumber, parseError: $parseError);
    }

    public static function invalidRegion(?string $actualRegion): self
    {
        return new self(PhoneValidationError::InvalidRegion, actualRegion: $actualRegion);
    }
}
