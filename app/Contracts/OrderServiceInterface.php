<?php

namespace App\Contracts;

use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;

interface OrderServiceInterface
{
    /**
     * Create a new order.
     *
     * @param array $data
     * @return Order
     */
    public function createOrder(array $data): Order;

    /**
     * Update an existing order.
     *
     * @param int $id
     * @param array $data
     * @return Order
     */
    public function updateOrder(int $id, array $data): Order;

    /**
     * Delete an order.
     *
     * @param int $id
     * @return bool
     * @throws \Exception if order has associated payments
     */
    public function deleteOrder(int $id): bool;

    /**
     * Get a single order by ID.
     *
     * @param int $id
     * @return Order|null
     */
    public function getOrder(int $id): ?Order;

    /**
     * Get paginated orders with optional filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getOrders(array $filters = [], int $perPage = 15): LengthAwarePaginator;
}
