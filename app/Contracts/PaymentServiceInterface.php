<?php

namespace App\Contracts;

use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PaymentServiceInterface
{
    /**
     * Process a payment for an order
     *
     * @param array $data Payment data including order_id, payment_method, payment_details
     * @return Payment Created payment record
     * @throws \InvalidArgumentException If order status is not "confirmed"
     */
    public function processPayment(array $data): Payment;

    /**
     * Retrieve a single payment by ID
     *
     * @param int $id Payment ID
     * @return Payment|null Payment record or null if not found
     */
    public function getPayment(int $id): ?Payment;

    /**
     * Retrieve paginated list of all payments
     *
     * @param int $perPage Number of items per page
     * @return LengthAwarePaginator Paginated payments
     */
    public function getPayments(int $perPage = 15): LengthAwarePaginator;

    /**
     * Retrieve all payments for a specific order
     *
     * @param int $orderId Order ID
     * @return Collection Collection of payments
     */
    public function getOrderPayments(int $orderId): Collection;
}
