<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\OrderRequest;
use App\Entity\Order;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Exception\MissingConstructorArgumentsException;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\SerializerInterface;
use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;

#[Route('/api/orders')]
final class OrderController extends AbstractController
{
    public function __construct(
        private readonly SerializerInterface $serializer,
        private readonly OrderRepository $orders,
    ) {
    }

    #[Route('', name: 'api_orders_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            /** @var OrderRequest $dto */
            $dto = $this->serializer->deserialize($request->getContent(), OrderRequest::class, 'json');
        } catch (ValueObjectCreateException $e) {
            return $this->validationError($e->getFieldName(), $e->getDescription(), $e->getValue());
        } catch (NotNormalizableValueException $e) {
            return $this->validationError($e->getPath() ?? '', $e->getMessage());
        } catch (MissingConstructorArgumentsException $e) {
            return $this->validationError(implode(', ', $e->getMissingConstructorArguments()), $e->getMessage());
        } catch (ExceptionInterface $e) {
            return $this->validationError('', $e->getMessage());
        }

        $order = Order::fromRequest($dto);
        $this->orders->save($order);

        return $this->json(['id' => $order->id, 'status' => 'created'], 201);
    }

    #[Route('/{id}', name: 'api_orders_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $order = $this->orders->find($id);
        if (!$order instanceof Order) {
            return $this->json(['error' => 'not_found'], 404);
        }

        return $this->json($this->serializer->normalize($order, 'json'));
    }

    private function validationError(string $field, string $description, mixed $value = null): JsonResponse
    {
        return $this->json([
            'error' => 'validation_failed',
            'field' => $field,
            'description' => $description,
            'value' => $value,
        ], 422);
    }
}
