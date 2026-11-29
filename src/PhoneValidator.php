<?php

declare(strict_types=1);

namespace Componenta\Stdlib;

use Componenta\Stdlib\Internal\PhoneNumberParser;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;

/** Validates the original input without normalizing it into a Phone value object. */
final class PhoneValidator
{
    private function __construct() {}

    /**
     * Returns null on success, otherwise the reason and available diagnostic details.
     * The optional region is both the parsing hint and a required detected region.
     * A null region requires a number that can be parsed without a regional hint.
     * Numbering-plan validity alone does not establish ownership or reachability.
     */
    public static function validate(string $value, ?string $region = null): ?PhoneValidationFailure
    {
        try {
            $number = PhoneNumberParser::parseValid($value, $region);
        } catch (NumberParseException $exception) {
            return PhoneValidationFailure::invalidNumber($exception->getMessage());
        }

        if ($number === null) {
            return PhoneValidationFailure::invalidNumber();
        }

        if ($region !== null) {
            $actualRegion = PhoneNumberUtil::getInstance()->getRegionCodeForNumber($number);
            if ($actualRegion !== strtoupper($region)) {
                return PhoneValidationFailure::invalidRegion($actualRegion);
            }
        }

        return null;
    }
}
