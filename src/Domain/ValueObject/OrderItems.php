<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use App\DTO\OrderItem;
use ZemEr1001\ValueObject\ValueObject\AbstractType\AbstractTypedList;

final class OrderItems extends AbstractTypedList
{
    public static function getElementClass(): string
    {
        return OrderItem::class;
    }

    public static function fromArray(array $items): self
    {
        $result = new self();
        foreach ($items as $item) {
            $result->append(OrderItem::fromArray($item));
        }

        return $result;
    }

    /**
     * @return list<array{sku: string, title: string, quantity: int, price: int}>
     */
    public function toArray(): array
    {
        $result = [];
        foreach ($this as $item) {
            $result[] = $item->toArray();
        }

        return $result;
    }
}
