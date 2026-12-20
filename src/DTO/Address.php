<?php

declare(strict_types=1);

namespace App\DTO;

use App\Domain\ValueObject\City;
use App\Domain\ValueObject\GeoPoint;
use App\Domain\ValueObject\Street;

final readonly class Address
{
    public function __construct(
        public City $city,
        public Street $street,
        public GeoPoint $geo,
    ) {
    }
}
