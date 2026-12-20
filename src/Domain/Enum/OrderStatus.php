<?php

declare(strict_types=1);

namespace App\Domain\Enum;

use ZemEr1001\ValueObject\ValueObject\AbstractType\StringBackedEnumTrait;
use ZemEr1001\ValueObject\ValueObject\Contract\Enum\EnumCreateFromMixed;
use ZemEr1001\ValueObject\ValueObject\Contract\Enum\EnumTryCreateFromMixed;

enum OrderStatus: string implements EnumCreateFromMixed, EnumTryCreateFromMixed
{
    use StringBackedEnumTrait;

    public const string DOMAIN_NAME = 'статус заказа';

    case New = 'new';
    case Paid = 'paid';
    case Shipped = 'shipped';
    case Cancelled = 'cancelled';
}
