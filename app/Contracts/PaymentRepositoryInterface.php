<?php

namespace App\Contracts;

use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PaymentRepositoryInterface
{
    /**
     * Create a new payment record
     *
     * @param array $data Payment data
     * @return Payment Created payment
     */
    public function create(array $data): Payment;

    /**
     * Find a payment by ID
     *
     * @param int $id Payment ID
     * @return Payment|null Payment or null if not found
     */
    public function find(int $id): ?Payment;

    /**
     * Find all payments for a specific order
     *
     * @param int $orderId Order ID
     * @return Collection Collection of payments
     */
    public function findByOrder(int $orderId): Collection;

    /**
     * Get paginated list of payments
     *
     * @param int $perPage Number of items per page
     * @return LengthAwarePaginator Paginated payments
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator;
}
