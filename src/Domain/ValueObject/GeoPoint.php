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
final readonly class GeoPoint implements CreateFrom, TryCreateFrom, ConvertToScalar, JsonSerializable
{
    public const string DOMAIN_NAME = 'координаты';

    public function __construct(
        public float $lat,
        public float $lon,
    ) {
    }

    public static function from(mixed $value): static
    {
        if ($value instanceof self) {
            return $value;
        }

        if (
            !is_array($value)
            || !isset($value['lat'], $value['lon'])
            || !is_numeric($value['lat'])
            || !is_numeric($value['lon'])
        ) {
            throw new ValueObjectCreateException(
                message: '"Geo Point" MUST BE an array with numeric "lat" and "lon".',
                description: '"координаты" должны содержать числовые "lat" и "lon".',
                fieldName: self::DOMAIN_NAME,
                value: $value,
            );
        }

        $lat = (float) $value['lat'];
        $lon = (float) $value['lon'];

        if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
            throw new ValueObjectCreateException(
                message: '"Geo Point" coordinates are out of range.',
                description: '"координаты" вне допустимого диапазона: широта от -90 до 90, долгота от -180 до 180.',
                fieldName: self::DOMAIN_NAME,
                value: $value,
            );
        }

        return new self($lat, $lon);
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
        return ['lat' => $this->lat, 'lon' => $this->lon];
    }

    public function jsonSerialize(): array
    {
        return $this->toScalar();
    }
}
