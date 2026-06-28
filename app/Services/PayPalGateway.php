<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Order;
use Illuminate\Support\Str;

class PayPalGateway implements PaymentGatewayInterface
{
    /**
     * Process a payment through the PayPal gateway
     *
     * @param Order $order The order to process payment for
     * @param array $paymentDetails Payment details including paypal_email and transaction_id
     * @return array Payment result with status, transaction_id, and gateway_response
     */
    public function process(Order $order, array $paymentDetails): array
    {
        // Validate payment details first
        if (!$this->validate($paymentDetails)) {
            return [
                'status' => 'failed',
                'transaction_id' => null,
                'gateway_response' => [
                    'error' => 'Payment validation failed',
                    'message' => 'Invalid PayPal details provided',
                ],
            ];
        }

        // Simulate PayPal API interaction
        // In a real implementation, this would call PayPal's REST API or SDK
        $transactionId = $this->generateTransactionReference();
        
        // Simulate successful processing (90% success rate for demonstration)
        $isSuccessful = rand(1, 100) <= 90;

        if ($isSuccessful) {
            return [
                'status' => 'successful',
                'transaction_id' => $transactionId,
                'gateway_response' => [
                    'paypal_transaction_id' => $paymentDetails['transaction_id'] ?? $transactionId,
                    'payer_email' => $paymentDetails['paypal_email'],
                    'payment_status' => 'COMPLETED',
                    'message' => 'Payment processed successfully',
                ],
            ];
        } else {
            return [
                'status' => 'failed',
                'transaction_id' => $transactionId,
                'gateway_response' => [
                    'error' => 'Payment declined',
                    'code' => 'PAYMENT_DENIED',
                    'message' => 'PayPal payment processing failed',
                ],
            ];
        }
    }

    /**
     * Validate PayPal payment details
     *
     * @param array $paymentDetails Payment details to validate
     * @return bool True if valid, false otherwise
     */
    public function validate(array $paymentDetails): bool
    {
        // Check required fields
        if (!isset($paymentDetails['paypal_email'])) {
            return false;
        }

        $paypalEmail = $paymentDetails['paypal_email'];

        // Validate PayPal email format
        if (!$this->validateEmail($paypalEmail)) {
            return false;
        }

        // Validate transaction ID format if provided
        if (isset($paymentDetails['transaction_id']) && !$this->validateTransactionId($paymentDetails['transaction_id'])) {
            return false;
        }

        return true;
    }

    /**
     * Process a refund for a PayPal transaction
     *
     * @param string $transactionId PayPal transaction ID
     * @param float $amount Amount to refund
     * @return array Refund result with status and gateway response
     */
    public function refund(string $transactionId, float $amount): array
    {
        // Simulate PayPal refund processing
        // In a real implementation, this would call PayPal's refund API
        
        return [
            'status' => 'successful',
            'refund_id' => 'REFUND-' . strtoupper(Str::random(12)),
            'gateway_response' => [
                'original_transaction_id' => $transactionId,
                'refund_amount' => $amount,
                'refund_status' => 'COMPLETED',
                'message' => 'Refund processed successfully',
            ],
        ];
    }

    /**
     * Get the gateway name/identifier
     *
     * @return string Gateway name
     */
    public function getName(): string
    {
        return 'paypal';
    }

    /**
     * Validate email format
     *
     * @param string $email Email to validate
     * @return bool True if valid, false otherwise
     */
    protected function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate PayPal transaction ID format
     * PayPal transaction IDs are typically alphanumeric strings
     *
     * @param string $transactionId Transaction ID to validate
     * @return bool True if valid, false otherwise
     */
    protected function validateTransactionId(string $transactionId): bool
    {
        // PayPal transaction IDs are typically 17 characters alphanumeric
        // Format: XXXXXXXXXXXXX1234 (mix of letters and numbers)
        return preg_match('/^[A-Z0-9]{10,20}$/i', $transactionId) === 1;
    }

    /**
     * Generate a unique PayPal transaction reference
     *
     * @return string Transaction reference
     */
    protected function generateTransactionReference(): string
    {
        return 'PAYPAL-' . strtoupper(Str::random(17));
    }

    /**
     * Get PayPal API credentials from environment variables
     *
     * @return array Array with client_id and secret
     */
    protected function getCredentials(): array
    {
        return [
            'client_id' => env('PAYPAL_CLIENT_ID'),
            'secret' => env('PAYPAL_SECRET'),
        ];
    }
}
