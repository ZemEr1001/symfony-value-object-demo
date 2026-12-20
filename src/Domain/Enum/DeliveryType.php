<?php

declare(strict_types=1);

namespace App\Domain\Enum;

use ZemEr1001\ValueObject\ValueObject\AbstractType\IntBackedEnumTrait;
use ZemEr1001\ValueObject\ValueObject\Contract\Enum\EnumCreateFromMixed;
use ZemEr1001\ValueObject\ValueObject\Contract\Enum\EnumTryCreateFromMixed;

enum DeliveryType: int implements EnumCreateFromMixed, EnumTryCreateFromMixed
{
    use IntBackedEnumTrait;

    public const string DOMAIN_NAME = 'способ доставки';

    case Courier = 1;
    case Pickup = 2;
    case Post = 3;
}
