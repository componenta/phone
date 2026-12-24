<?php

declare(strict_types=1);

namespace Componenta\Stdlib;

use Componenta\Stdlib\Internal\PhoneNumberParser;
use InvalidArgumentException;
use JsonSerializable;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Stringable;

final class Phone implements Stringable, JsonSerializable
{
    private const string E164_PATTERN = '/\A\+[1-9][0-9]{1,14}\z/';

    private function __construct(
        public readonly string $value,
        private readonly PhoneNumber $parsed,
    ) {}


    /**
     * Parses and validates a phone number string.
     * Region is used only as a parsing hint for local formats (e.g. "916 123-45-67").
     * Numbers starting with "+" are parsed region-agnostically.
     * The region is not stored; use detectedRegion() to get the actual region.
     * Stores the result in E164 format internally.
     *
     * @throws InvalidArgumentException If the number is empty, cannot be parsed, or is invalid.
     */
    public static function create(string $phone, string $region = 'RU'): self
    {
        if (preg_match('/[\x00-\x1f\x7f]/', $phone) === 1) {
            throw new InvalidArgumentException('Phone number contains control characters.');
        }

        $phone = trim($phone);
        if ($phone === '') {
            throw new InvalidArgumentException('Phone number cannot be empty.');
        }

        try {
            $number = PhoneNumberParser::parseValid($phone, strtoupper($region));
            if ($number === null) {
                throw new InvalidArgumentException('Invalid phone number or unsupported extension.');
            }

            return self::fromParsed($number);
        } catch (NumberParseException $e) {
            throw new InvalidArgumentException('Invalid phone number format.', previous: $e);
        }
    }

    /**
     * Creates an instance from a pre-validated E164 string (e.g. from database).
     * Validates through libphonenumber to preserve invariants, not just a regex check.
     *
     * @throws InvalidArgumentException If the E164 value cannot be parsed or is invalid.
     */
    public static function fromE164(string $e164): self
    {
        if (preg_match(self::E164_PATTERN, $e164) !== 1) {
            throw new InvalidArgumentException('Expected a canonical E.164 number.');
        }

        $phone = self::create($e164);
        if ($phone->value !== $e164) {
            throw new InvalidArgumentException('Expected a canonical E.164 number.');
        }

        return $phone;
    }

    /**
     * Returns null instead of throwing on invalid input.
     */
    public static function tryCreate(string $phone, string $region = 'RU'): ?self
    {
        try {
            return self::create($phone, $region);
        } catch (InvalidArgumentException) {
            return null;
        }
    }


    /**
     * Checks whether a raw string is a valid phone number for the given region.
     */
    public static function isValid(string $phone, string $region = 'RU'): bool
    {
        return self::tryCreate($phone, $region) !== null;
    }


    /**
     * Returns the number in the requested format.
     */
    public function format(PhoneNumberFormat $format = PhoneNumberFormat::INTERNATIONAL): string
    {
        return self::util()->format($this->parsed, $format);
    }

    /**
     * Returns the number in national format: "(916) 123-45-67"
     */
    public function toNational(): string
    {
        return $this->format(PhoneNumberFormat::NATIONAL);
    }

    /**
     * Returns the number in international format: "+7 916 123-45-67"
     */
    public function toInternational(): string
    {
        return $this->format(PhoneNumberFormat::INTERNATIONAL);
    }

    /**
     * Returns the number in RFC 3966 format suitable for tel: links: "tel:+7-916-123-45-67"
     */
    public function toRfc3966(): string
    {
        return $this->format(PhoneNumberFormat::RFC3966);
    }

    /**
     * Masks the number for logs and UI.
     * Keeps the calling code and up to four trailing digits, hiding at least one digit.
     *
     * +7  -> "+7******4567"   (prefix length 2)
     * +44 -> "+44******3456"  (prefix length 3)
     * +1  -> "+1******2671"   (prefix length 2)
     */
    public function masked(): string
    {
        $e164        = $this->value;
        $prefixLen   = strlen((string) $this->countryCode()) + 1; // +1 for the leading "+"
        $nationalLength = strlen($e164) - $prefixLen;
        $visibleTail = min(4, max(0, $nationalLength - 1));
        $maskLen = $nationalLength - $visibleTail;

        return substr($e164, 0, $prefixLen)
            . str_repeat('*', max(0, $maskLen))
            . ($visibleTail > 0 ? substr($e164, -$visibleTail) : '');
    }

    /**
     * Returns the numeric country calling code: "+79161234567" -> 7
     */
    public function countryCode(): int
    {
        return $this->parsed->getCountryCode()
            ?? throw new \LogicException('Validated phone number has no country calling code.');
    }

    /** Returns the region code from numbering metadata, or null for non-geographic numbers. */
    public function detectedRegion(): ?string
    {
        $code = self::util()->getRegionCodeForNumber($this->parsed);

        if ($code === null || $code === 'ZZ' || $code === '001') {
            return null;
        }

        return $code;
    }


    /**
     * Compares two phone numbers by their normalized E164 value.
     */
    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }


    public function jsonSerialize(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }


    private static function fromParsed(PhoneNumber $number): self
    {
        $util = self::util();
        if ($number->hasExtension()) {
            throw new InvalidArgumentException('Invalid phone number or unsupported extension.');
        }

        $e164 = $util->format($number, PhoneNumberFormat::E164);
        if (preg_match(self::E164_PATTERN, $e164) !== 1) {
            throw new InvalidArgumentException('Phone number exceeds E.164 limits.');
        }

        return new self($e164, $number);
    }

    private static function util(): PhoneNumberUtil
    {
        return PhoneNumberUtil::getInstance();
    }
}
