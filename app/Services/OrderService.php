<?php

namespace App\Services;

use App\Contracts\OrderRepositoryInterface;
use App\Contracts\OrderServiceInterface;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;

class OrderService implements OrderServiceInterface
{
    /**
     * OrderService constructor.
     *
     * @param OrderRepositoryInterface $orderRepository
     */
    public function __construct(
        protected OrderRepositoryInterface $orderRepository
    ) {}

    /**
     * Create a new order.
     * Calculates the total from items and enforces "pending" status.
     *
     * @param array $data
     * @return Order
     */
    public function createOrder(array $data): Order
    {
        // Calculate total from items (sum of quantity × price)
        $total = $this->calculateTotal($data['items']);
        
        // Enforce "pending" status on order creation
        $data['total'] = $total;
        $data['status'] = OrderStatus::PENDING;

        return $this->orderRepository->create($data);
    }

    /**
     * Update an existing order.
     * Recalculates total if items are modified.
     * Enforces valid status transitions and business rules.
     *
     * @param int $id
     * @param array $data
     * @return Order
     * @throws \Exception if invalid status transition
     */
    public function updateOrder(int $id, array $data): Order
    {
        $order = $this->orderRepository->find($id);

        if (!$order) {
            throw new \Exception('Order not found', 404);
        }

        // If status is being updated, validate the transition
        if (isset($data['status'])) {
            $this->validateStatusTransition($order, $data['status']);
        }

        // Recalculate total if items are provided
        if (isset($data['items'])) {
            $data['total'] = $this->calculateTotal($data['items']);
        }

        return $this->orderRepository->update($id, $data);
    }

    /**
     * Validate order status transitions based on business rules.
     *
     * Valid transitions:
     * - pending → cancelled (customer/admin cancels before payment) ✅
     *
     * Invalid transitions:
     * - confirmed → cancelled (cannot cancel paid orders - requires refund process) ❌
     * - cancelled → any status (cannot reactivate cancelled orders) ❌
     * - manually changing to confirmed (should only happen via payment) ❌
     *
     * @param Order $order
     * @param string $newStatus
     * @return void
     * @throws \Exception if transition is invalid
     */
    protected function validateStatusTransition(Order $order, string $newStatus): void
    {
        $currentStatus = $order->status->value;
        
        // Cannot change status of cancelled orders
        if ($currentStatus === OrderStatus::CANCELLED->value) {
            throw new \Exception(
                'Cannot modify a cancelled order. Cancelled orders are final.',
                422
            );
        }

        // Cannot cancel confirmed orders (already paid - requires refund)
        if ($currentStatus === OrderStatus::CONFIRMED->value && $newStatus === OrderStatus::CANCELLED->value) {
            throw new \Exception(
                'Cannot cancel a confirmed order. The order has already been paid. Please contact support for refunds.',
                422
            );
        }

        // Only allow manual status change to "cancelled" for pending orders
        // "confirmed" status should only be set automatically via successful payment
        if ($newStatus !== OrderStatus::CANCELLED->value) {
            throw new \Exception(
                'Manual status updates are only allowed to "cancelled". Order confirmation happens automatically upon successful payment.',
                422
            );
        }

        // Additional check: Only pending orders can be cancelled
        if ($currentStatus !== OrderStatus::PENDING->value && $newStatus === OrderStatus::CANCELLED->value) {
            throw new \Exception(
                'Only pending orders can be cancelled. This order has status: ' . $currentStatus,
                422
            );
        }
    }

    /**
     * Delete an order.
     * Checks for payment existence and prevents deletion if payments exist.
     *
     * @param int $id
     * @return bool
     * @throws \Exception if order has associated payments
     */
    public function deleteOrder(int $id): bool
    {
        // Check if order has associated payments
        $order = $this->orderRepository->findWithPayments($id);
        
        if (!$order) {
            throw new \Exception('Order not found', 404);
        }

        // Prevent deletion if order has associated payments
        if ($order->payments()->count() > 0) {
            throw new \Exception('Cannot delete order. Associated payments exist.', 409);
        }

        return $this->orderRepository->delete($id);
    }

    /**
     * Get a single order by ID.
     *
     * @param int $id
     * @return Order|null
     */
    public function getOrder(int $id): ?Order
    {
        return $this->orderRepository->find($id);
    }

    /**
     * Get paginated orders with optional filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getOrders(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->orderRepository->paginate($filters, $perPage);
    }

    /**
     * Calculate order total from items.
     * Total = sum of (quantity × price) for all items.
     *
     * @param array $items
     * @return float
     */
    protected function calculateTotal(array $items): float
    {
        $total = 0.0;

        foreach ($items as $item) {
            $quantity = $item['quantity'] ?? 0;
            $price = $item['price'] ?? 0.0;
            $total += $quantity * $price;
        }

        return round($total, 2);
    }
}
