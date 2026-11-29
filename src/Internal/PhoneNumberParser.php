<?php

declare(strict_types=1);

namespace Componenta\Stdlib\Internal;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberUtil;

/** @internal Shared numbering-plan parsing and validation. */
final class PhoneNumberParser
{
    private function __construct() {}

    /** @throws NumberParseException If the input cannot be parsed. */
    public static function parseValid(string $value, ?string $region): ?PhoneNumber
    {
        $util = PhoneNumberUtil::getInstance();
        $number = $util->parse($value, $region);

        return $util->isValidNumber($number) ? $number : null;
    }
}
