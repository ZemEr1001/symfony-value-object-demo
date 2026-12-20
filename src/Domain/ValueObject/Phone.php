<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use Stringable;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\ValueObject\AbstractType\NonEmptyString;
use ZemEr1001\ValueObject\ValueObject\Validator;

#[DoctrineType]
final readonly class Phone extends NonEmptyString
{
    public const string DOMAIN_NAME = 'телефон';

    public static function validators(): iterable
    {
        yield from parent::validators();
        yield 'phone format' => new Validator(
            message: 'MUST BE a valid phone number.',
            description: 'должен быть корректным номером телефона.',
            validator: fn (mixed $value) => (is_scalar($value) || $value instanceof Stringable)
                && preg_match('/^\+?[0-9\s\-()]{10,20}$/', trim((string) $value)) === 1,
        );
    }
}
