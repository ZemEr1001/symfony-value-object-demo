<?php

declare(strict_types=1);

namespace App\DTO;

use App\Domain\ValueObject\Price;
use App\Domain\ValueObject\Quantity;
use App\Domain\ValueObject\Sku;
use App\Domain\ValueObject\Title;

final readonly class OrderItem
{
    public function __construct(
        public Sku $sku,
        public Title $title,
        public Quantity $quantity,
        public Price $price,
    ) {
    }

    /**
     * @return array{sku: string, title: string, quantity: int, price: int}
     */
    public function toArray(): array
    {
        return [
            'sku' => $this->sku->toScalar(),
            'title' => $this->title->toScalar(),
            'quantity' => $this->quantity->toScalar(),
            'price' => $this->price->toScalar(),
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            Sku::from($data['sku'] ?? null),
            Title::from($data['title'] ?? null),
            Quantity::from($data['quantity'] ?? null),
            Price::from($data['price'] ?? null),
        );
    }
}
