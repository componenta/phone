# Componenta Phone

Phone number value object backed by `giggsey/libphonenumber-for-php`.

Use it when phone numbers should be validated, normalized to E.164, formatted for UI, and serialized as a stable string.

## Installation

```bash
composer require componenta/phone
```

## Related Packages

This package is standalone but relies on `giggsey/libphonenumber-for-php`.

| Package | Why it may be used nearby |
|---|---|
| `componenta/validation` | Validates raw phone input before creating `Phone`. |
| `componenta/auth` | Can use phone numbers for OTP or passwordless flows. |
| `componenta/cqrs` | Registration/profile commands can type phone fields with this value object. |

## Usage

```php
use Componenta\Stdlib\Phone;

$phone = Phone::create('916 123-45-67', region: 'RU');

(string) $phone;          // "+79161234567"
$phone->toInternational();
$phone->toNational();
$phone->toRfc3966();
$phone->countryCode();    // 7
$phone->detectedRegion(); // "RU"
```

## Constructors

- `Phone::create($phone, $region = 'RU')` parses and validates raw input
- `Phone::fromE164($e164)` requires a canonical E.164 string and validates it against numbering metadata
- `Phone::tryCreate($phone, $region = 'RU')` returns `null` instead of throwing

The region is only a parsing hint for local formats. Numbers starting with `+` are parsed region-agnostically. The stored value is always E.164.

## Validation And Errors

`PhoneValidator::validate(string $value, ?string $region = null): ?PhoneValidationFailure` checks raw input without creating a value object or normalizing to E.164. Returns `null` for valid input. When provided, `region` is both the parsing hint and the required detected region (comparison is case-insensitive); with `null`, parsing must succeed without a regional hint. Failure exposes `reason` (`PhoneValidationError::InvalidNumber` or `PhoneValidationError::InvalidRegion`), optional `parseError` for parser failures and `actualRegion` for region mismatches (including `001` for non-geographic numbers). The raw check accepts extensions permitted by libphonenumber, unlike the `Phone` value object. It does not establish ownership or reachability.

Invalid input throws `InvalidArgumentException`. Static `isValid()` can be used for boolean checks when no value object is needed.

## Serialization

`__toString()` and `jsonSerialize()` return the E.164 value. `masked()` keeps the calling code and up to four trailing digits. It hides at least one national digit, even for short numbers.

Before upgrading from 1.x, export stored PHP-serialized `Phone` objects as E.164 strings using 1.x. Rebuild them with `Phone::fromE164()` after upgrading.

## Performance

The parsed number is reused from construction for formatting and classification.

Extensions are rejected rather than silently discarded. Non-geographic calling codes return null from `detectedRegion()`. Numbering-plan validation does not verify ownership or reachability.
