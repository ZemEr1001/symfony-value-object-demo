<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\ValueObject\AbstractType\LengthLimitString;

#[DoctrineType]
final readonly class OrderNumber extends LengthLimitString
{
    public const int LENGTH_LIMIT = 32;
    public const string DOMAIN_NAME = 'номер заказа';
}
