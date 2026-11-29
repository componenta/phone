<?php

declare(strict_types=1);

namespace Componenta\Stdlib;

enum PhoneValidationError
{
    case InvalidNumber;
    case InvalidRegion;
}
