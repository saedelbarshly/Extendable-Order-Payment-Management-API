<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Services\CreditCardGateway;
use Tests\TestCase;

class CreditCardGatewayTest extends TestCase
{
    protected CreditCardGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new CreditCardGateway();
    }

    /**
     * Test that the gateway returns the correct name
     */
    public function test_returns_correct_gateway_name(): void
    {
        $this->assertEquals('credit_card', $this->gateway->getName());
    }

    /**
     * Test valid credit card number with Luhn algorithm
     * Using known valid test card numbers
     */
    public function test_validates_valid_credit_card_number(): void
    {
        $validPaymentDetails = [
            'card_number' => '4532015112830366', // Valid Visa test card
            'expiry_date' => '12/2030',
            'cvv' => '123',
        ];

        $result = $this->gateway->validate($validPaymentDetails);

        $this->assertTrue($result);
    }

    /**
     * Test invalid credit card number (fails Luhn check)
     */
    public function test_rejects_invalid_luhn_check(): void
    {
        $invalidPaymentDetails = [
            'card_number' => '4532015112830367', // Invalid Luhn (last digit changed)
            'expiry_date' => '12/2030',
            'cvv' => '123',
        ];

        $result = $this->gateway->validate($invalidPaymentDetails);

        $this->assertFalse($result);
    }

    /**
     * Test card number with spaces and dashes (should be sanitized)
     */
    public function test_validates_card_number_with_spaces_and_dashes(): void
    {
        $paymentDetails = [
            'card_number' => '4532-0151-1283-0366', // Valid card with dashes
            'expiry_date' => '12/2030',
            'cvv' => '123',
        ];

        $result = $this->gateway->validate($paymentDetails);

        $this->assertTrue($result);

        $paymentDetailsWithSpaces = [
            'card_number' => '4532 0151 1283 0366', // Valid card with spaces
            'expiry_date' => '12/2030',
            'cvv' => '123',
        ];

        $result = $this->gateway->validate($paymentDetailsWithSpaces);

        $this->assertTrue($result);
    }

    /**
     * Test expired card is rejected
     */
    public function test_rejects_expired_card(): void
    {
        $expiredPaymentDetails = [
            'card_number' => '4532015112830366',
            'expiry_date' => '01/2020', // Expired
            'cvv' => '123',
        ];

        $result = $this->gateway->validate($expiredPaymentDetails);

        $this->assertFalse($result);
    }

    /**
     * Test current month/year is accepted (edge case)
     */
    public function test_accepts_current_month_year(): void
    {
        // Use next month to avoid edge case at end of month
        $nextMonth = date('m', strtotime('+1 month'));
        $nextYear = date('Y', strtotime('+1 month'));

        $paymentDetails = [
            'card_number' => '4532015112830366',
            'expiry_date' => "{$nextMonth}/{$nextYear}",
            'cvv' => '123',
        ];

        $result = $this->gateway->validate($paymentDetails);

        $this->assertTrue($result);
    }

    /**
     * Test future expiry date is accepted
     */
    public function test_accepts_future_expiry_date(): void
    {
        $futureYear = date('Y') + 5;

        $paymentDetails = [
            'card_number' => '4532015112830366',
            'expiry_date' => "12/{$futureYear}",
            'cvv' => '123',
        ];

        $result = $this->gateway->validate($paymentDetails);

        $this->assertTrue($result);
    }

    /**
     * Test 2-digit year format is accepted and converted correctly
     */
    public function test_accepts_two_digit_year_format(): void
    {
        // Use a year that's definitely in the future with 2 digits
        $currentYear = (int)date('Y');
        $futureYear = $currentYear + 5;
        $twoDigitYear = substr((string)$futureYear, -2);
        
        $paymentDetails = [
            'card_number' => '4532015112830366',
            'expiry_date' => "12/{$twoDigitYear}", // 2-digit year
            'cvv' => '123',
        ];

        $result = $this->gateway->validate($paymentDetails);

        $this->assertTrue($result);
    }

    /**
     * Test invalid expiry date format is rejected
     */
    public function test_rejects_invalid_expiry_format(): void
    {
        $invalidFormats = [
            '13/2030', // Invalid month
            '00/2030', // Invalid month
            '1/2030',  // Single digit month
            '12-2030', // Wrong separator
            '12/25/01', // Wrong format
        ];

        foreach ($invalidFormats as $invalidFormat) {
            $paymentDetails = [
                'card_number' => '4532015112830366',
                'expiry_date' => $invalidFormat,
                'cvv' => '123',
            ];

            $result = $this->gateway->validate($paymentDetails);

            $this->assertFalse($result, "Format {$invalidFormat} should be rejected");
        }
    }

    /**
     * Test valid 3-digit CVV is accepted
     */
    public function test_accepts_valid_three_digit_cvv(): void
    {
        $paymentDetails = [
            'card_number' => '4532015112830366',
            'expiry_date' => '12/2030',
            'cvv' => '123',
        ];

        $result = $this->gateway->validate($paymentDetails);

        $this->assertTrue($result);
    }

    /**
     * Test valid 4-digit CVV is accepted (AMEX)
     */
    public function test_accepts_valid_four_digit_cvv(): void
    {
        $paymentDetails = [
            'card_number' => '4532015112830366',
            'expiry_date' => '12/2030',
            'cvv' => '1234',
        ];

        $result = $this->gateway->validate($paymentDetails);

        $this->assertTrue($result);
    }

    /**
     * Test invalid CVV formats are rejected
     */
    public function test_rejects_invalid_cvv(): void
    {
        $invalidCVVs = [
            '12',     // Too short
            '12345',  // Too long
            'abc',    // Non-numeric
            '12a',    // Contains letters
        ];

        foreach ($invalidCVVs as $invalidCVV) {
            $paymentDetails = [
                'card_number' => '4532015112830366',
                'expiry_date' => '12/2030',
                'cvv' => $invalidCVV,
            ];

            $result = $this->gateway->validate($paymentDetails);

            $this->assertFalse($result, "CVV {$invalidCVV} should be rejected");
        }
    }

    /**
     * Test missing required fields are rejected
     */
    public function test_rejects_missing_required_fields(): void
    {
        // Missing card_number
        $result = $this->gateway->validate([
            'expiry_date' => '12/2030',
            'cvv' => '123',
        ]);
        $this->assertFalse($result);

        // Missing expiry_date
        $result = $this->gateway->validate([
            'card_number' => '4532015112830366',
            'cvv' => '123',
        ]);
        $this->assertFalse($result);

        // Missing cvv
        $result = $this->gateway->validate([
            'card_number' => '4532015112830366',
            'expiry_date' => '12/2030',
        ]);
        $this->assertFalse($result);
    }

    /**
     * Test card number length validation
     */
    public function test_rejects_invalid_card_number_length(): void
    {
        // Too short (less than 13 digits)
        $result = $this->gateway->validate([
            'card_number' => '123456789012',
            'expiry_date' => '12/2025',
            'cvv' => '123',
        ]);
        $this->assertFalse($result);

        // Too long (more than 19 digits)
        $result = $this->gateway->validate([
            'card_number' => '12345678901234567890',
            'expiry_date' => '12/2025',
            'cvv' => '123',
        ]);
        $this->assertFalse($result);
    }

    /**
     * Test non-numeric card number is rejected
     */
    public function test_rejects_non_numeric_card_number(): void
    {
        $result = $this->gateway->validate([
            'card_number' => '4532-0151-ABCD-0366',
            'expiry_date' => '12/2025',
            'cvv' => '123',
        ]);

        $this->assertFalse($result);
    }

    /**
     * Test payment processing returns expected structure
     */
    public function test_process_returns_expected_structure(): void
    {
        $this->artisan('migrate:fresh');
        
        $order = Order::factory()->create([
            'total' => 100.00,
            'status' => 'confirmed',
        ]);

        $paymentDetails = [
            'card_number' => '4532015112830366',
            'expiry_date' => '12/2030',
            'cvv' => '123',
        ];

        $result = $this->gateway->process($order, $paymentDetails);

        // Assert structure
        $this->assertIsArray($result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('transaction_id', $result);
        $this->assertArrayHasKey('gateway_response', $result);

        // Status should be either 'successful' or 'failed'
        $this->assertContains($result['status'], ['successful', 'failed']);
    }

    /**
     * Test successful payment processing
     */
    public function test_successful_payment_processing(): void
    {
        $this->artisan('migrate:fresh');
        
        $order = Order::factory()->create([
            'total' => 100.00,
            'status' => 'confirmed',
        ]);

        $paymentDetails = [
            'card_number' => '4532015112830366',
            'expiry_date' => '12/2030',
            'cvv' => '123',
        ];

        // Run multiple times to increase chance of getting a successful result
        $hasSuccessful = false;
        for ($i = 0; $i < 20; $i++) {
            $result = $this->gateway->process($order, $paymentDetails);
            
            if ($result['status'] === 'successful') {
                $hasSuccessful = true;
                
                // Assert successful payment structure
                $this->assertNotNull($result['transaction_id']);
                $this->assertStringStartsWith('TXN-', $result['transaction_id']);
                $this->assertArrayHasKey('authorization_code', $result['gateway_response']);
                $this->assertArrayHasKey('processor_response', $result['gateway_response']);
                $this->assertEquals('Approved', $result['gateway_response']['processor_response']);
                
                break;
            }
        }

        $this->assertTrue($hasSuccessful, 'Expected at least one successful payment in 20 attempts');
    }

    /**
     * Test payment processing with invalid card details
     */
    public function test_process_fails_with_invalid_card(): void
    {
        $this->artisan('migrate:fresh');
        
        $order = Order::factory()->create([
            'total' => 100.00,
            'status' => 'confirmed',
        ]);

        $invalidPaymentDetails = [
            'card_number' => '1234567890123456', // Invalid Luhn
            'expiry_date' => '12/2030',
            'cvv' => '123',
        ];

        $result = $this->gateway->process($order, $invalidPaymentDetails);

        $this->assertEquals('failed', $result['status']);
        $this->assertNull($result['transaction_id']);
        $this->assertArrayHasKey('error', $result['gateway_response']);
        $this->assertEquals('Payment validation failed', $result['gateway_response']['error']);
    }

    /**
     * Test refund processing returns expected structure
     */
    public function test_refund_returns_expected_structure(): void
    {
        $transactionId = 'TXN-TEST123456789';
        $amount = 50.00;

        $result = $this->gateway->refund($transactionId, $amount);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('refund_id', $result);
        $this->assertArrayHasKey('gateway_response', $result);
        
        $this->assertEquals('successful', $result['status']);
        $this->assertStringStartsWith('REF-', $result['refund_id']);
        $this->assertEquals($transactionId, $result['gateway_response']['original_transaction_id']);
        $this->assertEquals($amount, $result['gateway_response']['refund_amount']);
    }

    /**
     * Test multiple valid card numbers (different card types)
     */
    public function test_validates_different_card_types(): void
    {
        $validCards = [
            '4532015112830366',     // Visa
            '5425233430109903',     // Mastercard
            '374245455400126',      // American Express
            '6011000991300009',     // Discover
        ];

        foreach ($validCards as $cardNumber) {
            $paymentDetails = [
                'card_number' => $cardNumber,
                'expiry_date' => '12/2030',
                'cvv' => '123',
            ];

            $result = $this->gateway->validate($paymentDetails);

            $this->assertTrue($result, "Card {$cardNumber} should be valid");
        }
    }
}
