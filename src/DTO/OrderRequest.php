<?php

declare(strict_types=1);

namespace App\DTO;

use App\Domain\ValueObject\Money;
use App\Domain\ValueObject\OrderItems;
use App\Domain\ValueObject\OrderNumber;
use App\Domain\ValueObject\PlacedAt;
use App\Domain\ValueObject\PromisedAt;
use App\Domain\ValueObject\Tags;

final readonly class OrderRequest
{
    public function __construct(
        public OrderNumber $orderNumber,
        public PlacedAt $placedAt,
        public PromisedAt $promisedAt,
        public Money $total,
        public Customer $customer,
        public Delivery $delivery,
        public OrderItems $items,
        public Tags $tags,
    ) {
    }
}
