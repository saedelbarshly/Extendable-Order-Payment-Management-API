<?php

namespace App\Contracts;

use App\Models\Order;

interface PaymentGatewayInterface
{
    /**
     * Process a payment through the gateway
     *
     * @param Order $order The order to process payment for
     * @param array $paymentDetails Payment-specific details (card info, PayPal email, etc.)
     * @return array Payment result with status, transaction_id, and gateway_response
     */
    public function process(Order $order, array $paymentDetails): array;

    /**
     * Validate payment details before processing
     *
     * @param array $paymentDetails Payment-specific details to validate
     * @return bool True if valid, false otherwise
     */
    public function validate(array $paymentDetails): bool;

    /**
     * Process a refund for a transaction
     *
     * @param string $transactionId Gateway transaction ID
     * @param float $amount Amount to refund
     * @return array Refund result with status and gateway response
     */
    public function refund(string $transactionId, float $amount): array;

    /**
     * Get the gateway name/identifier
     *
     * @return string Gateway name (e.g., "credit_card", "paypal")
     */
    public function getName(): string;
}
