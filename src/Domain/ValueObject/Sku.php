<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use ZemEr1001\ValueObject\ValueObject\AbstractType\LengthLimitString;

final readonly class Sku extends LengthLimitString
{
    public const int LENGTH_LIMIT = 64;
    public const string DOMAIN_NAME = 'артикул';
}
