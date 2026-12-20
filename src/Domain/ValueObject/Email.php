<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use Stringable;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\ValueObject\AbstractType\NonEmptyString;
use ZemEr1001\ValueObject\ValueObject\Validator;

#[DoctrineType]
final readonly class Email extends NonEmptyString
{
    public const string DOMAIN_NAME = 'email';

    public static function validators(): iterable
    {
        yield from parent::validators();
        yield 'email format' => new Validator(
            message: 'MUST BE a valid email address.',
            description: 'должно быть корректным email-адресом.',
            validator: fn (mixed $value) => (is_scalar($value) || $value instanceof Stringable)
                && filter_var(trim((string) $value), FILTER_VALIDATE_EMAIL) !== false,
        );
    }
}
