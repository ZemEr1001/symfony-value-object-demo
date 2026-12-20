<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\ValueObject\AbstractType\AbstractDateTime;

#[DoctrineType]
final readonly class PromisedAt extends AbstractDateTime
{
    public const string DOMAIN_NAME = 'планируемая дата доставки';
}
