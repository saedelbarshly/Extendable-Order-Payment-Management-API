<?php

namespace App\Contracts;

interface PaymentGatewayFactoryInterface
{
    /**
     * Create and return a payment gateway instance for the specified payment method
     *
     * @param string $paymentMethod Payment method identifier (e.g., "credit_card", "paypal")
     * @return PaymentGatewayInterface Gateway instance
     * @throws \InvalidArgumentException If payment method is not supported
     */
    public function make(string $paymentMethod): PaymentGatewayInterface;

    /**
     * Register a new payment gateway mapping
     *
     * @param string $method Payment method identifier
     * @param string $gatewayClass Fully qualified gateway class name
     * @return void
     */
    public function register(string $method, string $gatewayClass): void;
}
