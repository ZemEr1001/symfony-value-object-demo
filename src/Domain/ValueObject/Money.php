<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use JsonSerializable;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType\DbType;
use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\ValueObject\Contract\ConvertToScalar;
use ZemEr1001\ValueObject\ValueObject\Contract\CreateFrom;
use ZemEr1001\ValueObject\ValueObject\Contract\TryCreateFrom;

#[DoctrineType(dbType: DbType::Jsonb)]
final readonly class Money implements CreateFrom, TryCreateFrom, ConvertToScalar, JsonSerializable
{
    public const string DOMAIN_NAME = 'сумма';

    public function __construct(
        public int $amount,
        public string $currency,
    ) {
    }

    public static function from(mixed $value): static
    {
        if ($value instanceof self) {
            return $value;
        }

        if (
            !is_array($value)
            || !isset($value['amount'], $value['currency'])
            || !is_numeric($value['amount'])
            || !is_string($value['currency'])
        ) {
            throw new ValueObjectCreateException(
                message: '"Money" MUST BE an array with "amount" and "currency".',
                description: '"сумма" должна содержать "amount" и "currency".',
                fieldName: self::DOMAIN_NAME,
                value: $value,
            );
        }

        $amount = (int) $value['amount'];
        $currency = strtoupper(trim($value['currency']));

        if ($amount < 0) {
            throw new ValueObjectCreateException(
                message: '"Money" amount MUST BE non-negative.',
                description: '"сумма" должна быть неотрицательной.',
                fieldName: self::DOMAIN_NAME,
                value: $value,
            );
        }

        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new ValueObjectCreateException(
                message: '"Money" currency MUST BE a three-letter code.',
                description: '"валюта" должна быть трёхбуквенным кодом, например RUB.',
                fieldName: self::DOMAIN_NAME,
                value: $value,
            );
        }

        return new self($amount, $currency);
    }

    public static function tryFrom(mixed $value): ?static
    {
        try {
            return self::from($value);
        } catch (ValueObjectCreateException) {
            return null;
        }
    }

    public function toScalar(): array
    {
        return ['amount' => $this->amount, 'currency' => $this->currency];
    }

    public function jsonSerialize(): array
    {
        return $this->toScalar();
    }
}
