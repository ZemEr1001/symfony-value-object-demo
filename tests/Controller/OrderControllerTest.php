<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class OrderControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        $schemaTool = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public function testCreateOrderStoresAllValueObjectsAndShowReturnsThem(): void
    {
        $this->client->jsonRequest('POST', '/api/orders', $this->validPayload());

        $this->assertResponseStatusCodeSame(201);
        $response = $this->jsonResponse();
        $this->assertSame('created', $response['status']);
        $this->assertIsInt($response['id']);
        $this->assertGreaterThan(0, $response['id']);
        $this->assertSame(1, $this->orderCount());

        $this->client->jsonRequest('GET', '/api/orders/'.$response['id']);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame([
            'id' => $response['id'],
            'order_number' => 'ORD-2026-000123',
            'placed_at' => '2026-12-20 14:03:11',
            'promised_at' => '2026-12-21 10:00:00',
            'total' => ['amount' => 4990, 'currency' => 'RUB'],
            'customer_email' => 'ivan@example.com',
            'customer_emails' => ['ivan@example.com', 'i.ivanov@mail.ru'],
            'customer_phones' => ['+7 900 123-45-67'],
            'customer_comment' => 'Позвонить за 15 минут',
            'delivery_type' => 2,
            'order_status' => 'new',
            'delivery_attempts' => 1,
            'delivery_city' => 'Казань',
            'delivery_street' => 'Баумана 12',
            'delivery_geo' => ['lat' => 55.79, 'lon' => 49.11],
            'items_as_array' => [
                ['sku' => 'A-100', 'title' => 'Кофе', 'quantity' => 2, 'price' => 350],
            ],
            'items' => [
                ['sku' => 'A-100', 'title' => 'Кофе', 'quantity' => 2, 'price' => 350],
            ],
            'tags' => ['urgent', 'gift'],
        ], $this->jsonResponse());
    }

    public function testCreateOrderAcceptsMissingOptionalComment(): void
    {
        $payload = $this->validPayload();
        unset($payload['customer']['comment']);

        $this->client->jsonRequest('POST', '/api/orders', $payload);

        $this->assertResponseStatusCodeSame(201);
        $id = $this->jsonResponse()['id'];

        $this->client->jsonRequest('GET', '/api/orders/'.$id);

        $this->assertResponseStatusCodeSame(200);
        $this->assertNull($this->jsonResponse()['customer_comment']);
    }

    public function testShowReturnsNotFoundForUnknownOrder(): void
    {
        $this->client->jsonRequest('GET', '/api/orders/999999');

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame(['error' => 'not_found'], $this->jsonResponse());
    }

    public function testCreateRejectsMalformedJson(): void
    {
        $this->client->request(
            'POST',
            '/api/orders',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{invalid json',
        );

        $this->assertResponseStatusCodeSame(422);
        $response = $this->jsonResponse();
        $this->assertSame('validation_failed', $response['error']);
        $this->assertSame('', $response['field']);
        $this->assertNotSame('', $response['description']);
        $this->assertSame(0, $this->orderCount());
    }

    #[DataProvider('invalidPayloadProvider')]
    public function testCreateRejectsInvalidValueObjects(
        \Closure $mutate,
        string $expectedField,
        string $expectedDescriptionPart,
        mixed $expectedValue,
    ): void {
        $payload = $this->validPayload();
        $mutate($payload);

        $this->client->jsonRequest('POST', '/api/orders', $payload);

        $this->assertResponseStatusCodeSame(422);
        $response = $this->jsonResponse();
        $this->assertSame('validation_failed', $response['error']);
        $this->assertSame($expectedField, $response['field']);
        $this->assertStringContainsString($expectedDescriptionPart, $response['description']);
        $this->assertSame($expectedValue, $response['value']);
        $this->assertSame(0, $this->orderCount());
    }

    /**
     * @return iterable<string, array{\Closure(array): void, string, string, mixed}>
     */
    public static function invalidPayloadProvider(): iterable
    {
        yield 'invalid email' => [
            static function (array &$payload): void {
                $payload['customer']['email'] = 'bad-email';
            },
            'email',
            'email-адресом',
            'bad-email',
        ];

        yield 'order number exceeds length limit' => [
            static function (array &$payload): void {
                $payload['order_number'] = str_repeat('A', 33);
            },
            'номер заказа',
            'не более "32"',
            str_repeat('A', 33),
        ];

        yield 'invalid phone' => [
            static function (array &$payload): void {
                $payload['customer']['phones'] = ['123'];
            },
            'телефон',
            'номером телефона',
            '123',
        ];

        yield 'unknown order status' => [
            static function (array &$payload): void {
                $payload['delivery']['status'] = 'unknown';
            },
            'статус заказа',
            'одним из значений',
            'unknown',
        ];

        yield 'unknown delivery type' => [
            static function (array &$payload): void {
                $payload['delivery']['type'] = 99;
            },
            'способ доставки',
            'одним из значений',
            99,
        ];

        yield 'geo latitude out of range' => [
            static function (array &$payload): void {
                $payload['delivery']['address']['geo'] = ['lat' => 155.79, 'lon' => 49.11];
            },
            'координаты',
            'вне допустимого диапазона',
            ['lat' => 155.79, 'lon' => 49.11],
        ];

        yield 'invalid money currency' => [
            static function (array &$payload): void {
                $payload['total'] = ['amount' => 100, 'currency' => 'RUBLE'];
            },
            'сумма',
            'валюта',
            ['amount' => 100, 'currency' => 'RUBLE'],
        ];

        yield 'negative price in item' => [
            static function (array &$payload): void {
                $payload['items'][0]['price'] = -1;
            },
            'цена',
            'неотрицательным',
            -1,
        ];

        yield 'empty item title' => [
            static function (array &$payload): void {
                $payload['items'][0]['title'] = '';
            },
            'название',
            'не пустой строкой',
            '',
        ];

        yield 'invalid email in emails list' => [
            static function (array &$payload): void {
                $payload['customer']['emails'] = ['not-an-email'];
            },
            'email',
            'email-адресом',
            'not-an-email',
        ];

        yield 'empty tag in tags list' => [
            static function (array &$payload): void {
                $payload['tags'] = [''];
            },
            'тег',
            'не пустой строкой',
            '',
        ];

        yield 'non-numeric delivery attempts' => [
            static function (array &$payload): void {
                $payload['delivery']['attempts'] = 'abc';
            },
            'количество',
            'неотрицательным целым числом',
            'abc',
        ];

        yield 'missing required items field' => [
            static function (array &$payload): void {
                unset($payload['items']);
            },
            'items',
            'requires the following parameters',
            null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'order_number' => 'ORD-2026-000123',
            'placed_at' => '2026-12-20 14:03:11',
            'promised_at' => '2026-12-21 10:00:00',
            'total' => ['amount' => 4990, 'currency' => 'RUB'],
            'customer' => [
                'email' => 'ivan@example.com',
                'emails' => ['ivan@example.com', 'i.ivanov@mail.ru'],
                'phones' => ['+7 900 123-45-67'],
                'comment' => 'Позвонить за 15 минут',
            ],
            'delivery' => [
                'type' => 2,
                'status' => 'new',
                'attempts' => 1,
                'address' => [
                    'city' => 'Казань',
                    'street' => 'Баумана 12',
                    'geo' => ['lat' => 55.79, 'lon' => 49.11],
                ],
            ],
            'items' => [
                ['sku' => 'A-100', 'title' => 'Кофе', 'quantity' => 2, 'price' => 350],
            ],
            'tags' => ['urgent', 'gift'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonResponse(): array
    {
        $content = (string) $this->client->getResponse()->getContent();

        return json_decode($content, true, flags: JSON_THROW_ON_ERROR);
    }

    private function orderCount(): int
    {
        return (int) static::getContainer()
            ->get(EntityManagerInterface::class)
            ->createQuery('SELECT COUNT(o) FROM '.Order::class.' o')
            ->getSingleScalarResult();
    }
}
