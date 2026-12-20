<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\ValueObject\AbstractType\AbstractList;

#[DoctrineType]
final class Emails extends AbstractList
{
    protected function getItemClass(): string
    {
        return Email::class;
    }
}
