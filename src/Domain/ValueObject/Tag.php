<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use ZemEr1001\ValueObject\ValueObject\AbstractType\NonEmptyString;

final readonly class Tag extends NonEmptyString
{
    public const string DOMAIN_NAME = 'тег';
}
