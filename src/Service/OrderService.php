<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * FASE 02: OrderService
 *
 * ✅ MEJORA: Orquesta la creación y gestión de pedidos
 *
 * ANTES (Controller):
 * - TODO el proceso de creación de pedidos en el controller (líneas 58-209)
 * - Más de 150 líneas de lógica de negocio
 * - Imposible de testear sin levantar el controller
 *
 * DESPUÉS (Service):
 * - Orquesta otros services (Tax, Shipping, Discount, Stock)
 * - Lógica clara y separada por responsabilidades
 * - Testeable de forma aislada con mocks
 * - Fácil de mantener y extender
 */
class OrderService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TaxCalculatorService $taxCalculator,
        private ShippingCalculatorService $shippingCalculator,
        private DiscountCalculatorService $discountCalculator,
        private StockService $stockService
    ) {
    }

    /**
     * Crea un nuevo pedido
     *
     * @param User $user Usuario que realiza el pedido
     * @param array $itemsData Array de items: [['product_id' => X, 'quantity' => Y], ...]
     * @param string $shippingType Tipo de envío: 'standard' o 'express'
     * @return Order Pedido creado
     * @throws \RuntimeException Si hay problemas de stock o validación
     */
    public function createOrder(User $user, array $itemsData, string $shippingType): Order
    {
        // Crear la orden
        $order = new Order();
        $order->setUser($user);

        // Procesar items y calcular subtotal
        $subtotal = 0;
        $totalItems = 0;

        foreach ($itemsData as $itemData) {
            $product = $this->entityManager->getRepository(Product::class)->find($itemData['product_id']);

            if (!$product) {
                throw new \RuntimeException("Product {$itemData['product_id']} not found");
            }

            $quantity = $itemData['quantity'];

            // Validar stock ANTES de reservar
            if (!$this->stockService->hasStock($product, $quantity)) {
                throw new \RuntimeException("Insufficient stock for product {$product->getName()}");
            }

            // Crear order item
            $price = (float) $product->getPrice();
            $itemTotal = $price * $quantity;

            $orderItem = new OrderItem();
            $orderItem->setProduct($product);
            $orderItem->setQuantity($quantity);
            $orderItem->setPrice(number_format($price, 2, '.', ''));
            $orderItem->setTotal(number_format($itemTotal, 2, '.', ''));

            $order->addItem($orderItem);

            $subtotal += $itemTotal;
            $totalItems += $quantity;

            // Reservar stock
            $this->stockService->reserve($product, $quantity);
        }

        // Aplicar descuento por volumen
        $subtotalAfterDiscount = $this->discountCalculator->applyDiscount($subtotal, $totalItems);
        $order->setSubtotal(number_format($subtotalAfterDiscount, 2, '.', ''));

        // Calcular impuestos (sobre subtotal CON descuento)
        $tax = $this->taxCalculator->calculate($subtotalAfterDiscount);
        $order->setTax(number_format($tax, 2, '.', ''));

        // Calcular envío
        $shippingCost = $this->shippingCalculator->calculate($user->getCountry(), $shippingType);
        $order->setShipping(number_format($shippingCost, 2, '.', ''));

        // Calcular total
        $total = $subtotalAfterDiscount + $tax + $shippingCost;
        $order->setTotal(number_format($total, 2, '.', ''));

        // Persistir
        $this->entityManager->persist($order);
        $this->entityManager->flush();

        return $order;
    }

    /**
     * Cancela un pedido y restaura el stock
     *
     * @param Order $order Pedido a cancelar
     * @throws \RuntimeException Si el pedido no se puede cancelar
     */
    public function cancelOrder(Order $order): void
    {
        // Validar que se puede cancelar
        if ($order->getStatus() === 'cancelled') {
            throw new \RuntimeException('Order is already cancelled');
        }

        if (in_array($order->getStatus(), ['shipped', 'delivered'])) {
            throw new \RuntimeException('Cannot cancel order that is already shipped or delivered');
        }

        // Restaurar stock de todos los items
        foreach ($order->getItems() as $item) {
            $this->stockService->restore($item->getProduct(), $item->getQuantity());
        }

        // Marcar como cancelado
        $order->setStatus('cancelled');

        $this->entityManager->persist($order);
        $this->entityManager->flush();
    }

    /**
     * Obtiene un pedido por ID
     *
     * @param int $orderId ID del pedido
     * @return Order|null
     */
    public function getOrder(int $orderId): ?Order
    {
        return $this->entityManager->getRepository(Order::class)->find($orderId);
    }
}
