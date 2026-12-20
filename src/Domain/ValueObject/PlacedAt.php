<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType\DbType;
use ZemEr1001\ValueObject\ValueObject\AbstractType\AbstractDateTime;

#[DoctrineType(dbType: DbType::DateTimeUtc)]
final readonly class PlacedAt extends AbstractDateTime
{
    public const string DOMAIN_NAME = 'дата оформления';
}
