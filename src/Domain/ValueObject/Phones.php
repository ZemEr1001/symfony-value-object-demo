<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\ValueObject\AbstractType\AbstractList;

#[DoctrineType]
final class Phones extends AbstractList
{
    protected function getItemClass(): string
    {
        return Phone::class;
    }
}
