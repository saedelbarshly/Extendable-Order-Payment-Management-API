<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Order;
use Illuminate\Support\Str;

class CreditCardGateway implements PaymentGatewayInterface
{
    /**
     * Process a payment through the credit card gateway
     *
     * @param Order $order The order to process payment for
     * @param array $paymentDetails Payment details including card_number, expiry_date, cvv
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
                    'message' => 'Invalid credit card details provided',
                ],
            ];
        }

        // Simulate payment processing
        // In a real implementation, this would call an actual payment gateway API
        $transactionId = $this->generateTransactionId();
        
        // Simulate successful processing (90% success rate for demonstration)
        $isSuccessful = rand(1, 100) <= 90;

        if ($isSuccessful) {
            return [
                'status' => 'successful',
                'transaction_id' => $transactionId,
                'gateway_response' => [
                    'authorization_code' => strtoupper(Str::random(6)),
                    'processor_response' => 'Approved',
                    'message' => 'Payment processed successfully',
                ],
            ];
        } else {
            return [
                'status' => 'failed',
                'transaction_id' => $transactionId,
                'gateway_response' => [
                    'error' => 'Card declined',
                    'code' => 'insufficient_funds',
                    'message' => 'Payment processing failed',
                ],
            ];
        }
    }

    /**
     * Validate credit card payment details
     *
     * @param array $paymentDetails Payment details to validate
     * @return bool True if valid, false otherwise
     */
    public function validate(array $paymentDetails): bool
    {
        // Check required fields
        if (!isset($paymentDetails['card_number'], $paymentDetails['expiry_date'], $paymentDetails['cvv'])) {
            return false;
        }

        $cardNumber = $paymentDetails['card_number'];
        $expiryDate = $paymentDetails['expiry_date'];
        $cvv = $paymentDetails['cvv'];

        // Validate card number using Luhn algorithm
        if (!$this->validateLuhn($cardNumber)) {
            return false;
        }

        // Validate expiration date (must be future date)
        if (!$this->validateExpiryDate($expiryDate)) {
            return false;
        }

        // Validate CVV (3-4 digits)
        if (!$this->validateCVV($cvv)) {
            return false;
        }

        return true;
    }

    /**
     * Process a refund for a credit card transaction
     *
     * @param string $transactionId Gateway transaction ID
     * @param float $amount Amount to refund
     * @return array Refund result with status and gateway response
     */
    public function refund(string $transactionId, float $amount): array
    {
        // Simulate refund processing
        // In a real implementation, this would call the payment gateway's refund API
        
        return [
            'status' => 'successful',
            'refund_id' => 'REF-' . strtoupper(Str::random(12)),
            'gateway_response' => [
                'original_transaction_id' => $transactionId,
                'refund_amount' => $amount,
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
        return 'credit_card';
    }

    /**
     * Validate card number using the Luhn algorithm
     *
     * @param string $cardNumber Card number to validate
     * @return bool True if valid, false otherwise
     */
    protected function validateLuhn(string $cardNumber): bool
    {
        // Sanitize and ensure string type
        $cardNumber = (string) $this->sanitizeCardNumber($cardNumber);

        // Card number must be numeric and between 13-19 digits
        if (!ctype_digit($cardNumber) || strlen($cardNumber) < 13 || strlen($cardNumber) > 19) {
            return false;
        }

        // Implement Luhn algorithm
        $sum = 0;
        $length = strlen($cardNumber);
        $parity = $length % 2;

        for ($i = 0; $i < $length; $i++) {
            $digit = (int) $cardNumber[$i];

            // Double every second digit from the right
            if ($i % 2 == $parity) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
        }

        // Valid if sum is divisible by 10
        return ($sum % 10) === 0;
    }

    /**
     * Validate expiration date (must be a future date)
     *
     * @param string $expiryDate Expiry date in MM/YYYY or MM/YY format
     * @return bool True if valid and future date, false otherwise
     */
    protected function validateExpiryDate(string $expiryDate): bool
    {
        // Expected format: MM/YYYY or MM/YY
        if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2}|\d{4})$/', $expiryDate, $matches)) {
            return false;
        }

        $month = (int) $matches[1];
        $year = (int) $matches[2];

        // Convert 2-digit year to 4-digit year
        if (strlen($matches[2]) === 2) {
            $currentCentury = (int) substr((string) date('Y'), 0, 2);
            $year += $currentCentury * 100;
        }

        // Check if the expiration date is in the future
        $expiryTimestamp = mktime(23, 59, 59, $month, 1, $year);
        $currentTimestamp = time();

        return $expiryTimestamp >= $currentTimestamp;
    }

    /**
     * Validate CVV (3-4 digits)
     *
     * @param string $cvv CVV to validate
     * @return bool True if valid, false otherwise
     */
    protected function validateCVV(string $cvv): bool
    {
        return preg_match('/^\d{3,4}$/', $cvv) === 1;
    }

    /**
     * Remove spaces and dashes from card number
     *
     * @param string $cardNumber Card number to sanitize
     * @return string Sanitized card number
     */
    protected function sanitizeCardNumber(string $cardNumber): string
    {
        return str_replace([' ', '-'], '', $cardNumber);
    }

    /**
     * Generate a unique transaction ID
     *
     * @return string Transaction ID
     */
    protected function generateTransactionId(): string
    {
        return 'TXN-' . strtoupper(Str::random(16));
    }

    /**
     * Get API credentials from environment variables
     *
     * @return array Array with api_key and secret
     */
    protected function getCredentials(): array
    {
        return [
            'api_key' => env('CREDIT_CARD_GATEWAY_API_KEY'),
            'secret' => env('CREDIT_CARD_GATEWAY_SECRET'),
        ];
    }
}
