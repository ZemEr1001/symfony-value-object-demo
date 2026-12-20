<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\ValueObject\AbstractType\NonEmptyString;

#[DoctrineType]
final readonly class City extends NonEmptyString
{
    public const string DOMAIN_NAME = 'город';
}
