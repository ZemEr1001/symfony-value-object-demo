<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType\DbType;
use ZemEr1001\ValueObject\ValueObject\AbstractType\UnsignedInteger;

#[DoctrineType(dbType: DbType::Bigint)]
final readonly class Price extends UnsignedInteger
{
    public const string DOMAIN_NAME = 'цена';
}
