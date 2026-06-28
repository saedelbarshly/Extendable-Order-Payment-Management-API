<?php

namespace Tests\Feature;

use App\Contracts\PaymentGatewayFactoryInterface;
use App\Services\CreditCardGateway;
use App\Services\PayPalGateway;
use Tests\TestCase;

class PaymentGatewayRegistrationTest extends TestCase
{
    /**
     * Test that payment gateway factory is properly bound in service container
     */
    public function test_payment_gateway_factory_is_registered(): void
    {
        $factory = $this->app->make(PaymentGatewayFactoryInterface::class);

        $this->assertInstanceOf(PaymentGatewayFactoryInterface::class, $factory);
    }

    /**
     * Test that credit card gateway can be resolved from factory
     */
    public function test_credit_card_gateway_is_registered(): void
    {
        $factory = $this->app->make(PaymentGatewayFactoryInterface::class);
        $gateway = $factory->make('credit_card');

        $this->assertInstanceOf(CreditCardGateway::class, $gateway);
        $this->assertEquals('credit_card', $gateway->getName());
    }

    /**
     * Test that PayPal gateway can be resolved from factory
     */
    public function test_paypal_gateway_is_registered(): void
    {
        $factory = $this->app->make(PaymentGatewayFactoryInterface::class);
        $gateway = $factory->make('paypal');

        $this->assertInstanceOf(PayPalGateway::class, $gateway);
        $this->assertEquals('paypal', $gateway->getName());
    }

    /**
     * Test that factory throws exception for unsupported payment method
     */
    public function test_factory_throws_exception_for_unsupported_gateway(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Payment gateway for method 'stripe' is not registered.");

        $factory = $this->app->make(PaymentGatewayFactoryInterface::class);
        $factory->make('stripe');
    }

    /**
     * Test that gateways are resolved with dependency injection
     */
    public function test_gateways_can_be_resolved_from_container(): void
    {
        // Both gateways should be resolvable from the container
        $ccGateway = $this->app->make(CreditCardGateway::class);
        $ppGateway = $this->app->make(PayPalGateway::class);

        $this->assertInstanceOf(CreditCardGateway::class, $ccGateway);
        $this->assertInstanceOf(PayPalGateway::class, $ppGateway);
    }
}
