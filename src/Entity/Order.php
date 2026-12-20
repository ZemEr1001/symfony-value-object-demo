<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Enum\DeliveryType;
use App\Domain\Enum\OrderStatus;
use App\Domain\ValueObject\City;
use App\Domain\ValueObject\Comment;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\Emails;
use App\Domain\ValueObject\GeoPoint;
use App\Domain\ValueObject\Money;
use App\Domain\ValueObject\OrderItems;
use App\Domain\ValueObject\OrderNumber;
use App\Domain\ValueObject\Phone;
use App\Domain\ValueObject\Phones;
use App\Domain\ValueObject\PlacedAt;
use App\Domain\ValueObject\PromisedAt;
use App\Domain\ValueObject\Quantity;
use App\Domain\ValueObject\Street;
use App\Domain\ValueObject\Tags;
use App\DTO\OrderRequest;
use App\Repository\OrderRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'orders')]
final class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    public private(set) ?int $id = null;

    #[ORM\Column(type: OrderNumber::class)]
    public private(set) OrderNumber $orderNumber;

    #[ORM\Column(type: PlacedAt::class)]
    public private(set) PlacedAt $placedAt;

    #[ORM\Column(type: PromisedAt::class)]
    public private(set) PromisedAt $promisedAt;

    #[ORM\Column(type: Money::class)]
    public private(set) Money $total;

    #[ORM\Column(type: Email::class)]
    public private(set) Email $customerEmail;

    #[ORM\Column(type: Emails::class)]
    public private(set) Emails $customerEmails;

    #[ORM\Column(type: Phones::class)]
    public private(set) Phones $customerPhones;

    #[ORM\Column(type: Comment::class, nullable: true)]
    public private(set) ?Comment $customerComment = null;

    #[ORM\Column(type: Types::INTEGER, enumType: DeliveryType::class)]
    public private(set) DeliveryType $deliveryType;

    #[ORM\Column(type: Types::STRING, length: 32, enumType: OrderStatus::class)]
    public private(set) OrderStatus $orderStatus;

    #[ORM\Column(type: Quantity::class)]
    public private(set) Quantity $deliveryAttempts;

    #[ORM\Column(type: City::class)]
    public private(set) City $deliveryCity;

    #[ORM\Column(type: Street::class)]
    public private(set) Street $deliveryStreet;

    #[ORM\Column(type: GeoPoint::class)]
    public private(set) GeoPoint $deliveryGeo;

    /**
     * @var list<array{sku: string, title: string, quantity: int, price: int}>
     */
    #[ORM\Column(type: Types::JSON)]
    public private(set) array $itemsAsArray = [];

    public OrderItems $items {
        get {
            return OrderItems::fromArray($this->itemsAsArray);
        }
        set(OrderItems $items) {
            $this->itemsAsArray = $items->toArray();
        }
    }

    #[ORM\Column(type: Tags::class)]
    public private(set) Tags $tags;

    private function __construct()
    {
    }

    public static function fromRequest(OrderRequest $request): self
    {
        $order = new self();
        $order->orderNumber = $request->orderNumber;
        $order->placedAt = $request->placedAt;
        $order->promisedAt = $request->promisedAt;
        $order->total = $request->total;
        $order->customerEmail = $request->customer->email;
        $order->customerEmails = $request->customer->emails;
        $order->customerPhones = $request->customer->phones;
        $order->customerComment = $request->customer->comment;
        $order->deliveryType = $request->delivery->type;
        $order->orderStatus = $request->delivery->status;
        $order->deliveryAttempts = $request->delivery->attempts;
        $order->deliveryCity = $request->delivery->address->city;
        $order->deliveryStreet = $request->delivery->address->street;
        $order->deliveryGeo = $request->delivery->address->geo;
        $order->items = $request->items;
        $order->tags = $request->tags;

        return $order;
    }
}
