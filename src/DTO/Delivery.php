<?php

declare(strict_types=1);

namespace App\DTO;

use App\Domain\Enum\DeliveryType;
use App\Domain\Enum\OrderStatus;
use App\Domain\ValueObject\Quantity;

final readonly class Delivery
{
    public function __construct(
        public DeliveryType $type,
        public OrderStatus $status,
        public Quantity $attempts,
        public Address $address,
    ) {
    }
}
