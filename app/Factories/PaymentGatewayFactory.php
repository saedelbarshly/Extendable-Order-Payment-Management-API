<?php

namespace App\Factories;

use App\Contracts\PaymentGatewayFactoryInterface;
use App\Contracts\PaymentGatewayInterface;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class PaymentGatewayFactory implements PaymentGatewayFactoryInterface
{
    /**
     * Mapping of payment methods to gateway class names
     *
     * @var array<string, string>
     */
    protected array $gateways = [];

    /**
     * Laravel service container instance
     *
     * @var Container
     */
    protected Container $container;

    /**
     * Create a new PaymentGatewayFactory instance
     *
     * @param Container $container Laravel service container
     */
    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * Create and return a payment gateway instance for the specified payment method
     *
     * @param string $paymentMethod Payment method identifier (e.g., "credit_card", "paypal")
     * @return PaymentGatewayInterface Gateway instance
     * @throws InvalidArgumentException If payment method is not supported
     */
    public function make(string $paymentMethod): PaymentGatewayInterface
    {
        if (!isset($this->gateways[$paymentMethod])) {
            throw new InvalidArgumentException(
                "Payment gateway for method '{$paymentMethod}' is not registered."
            );
        }

        $gatewayClass = $this->gateways[$paymentMethod];

        // Resolve the gateway from the service container for dependency injection
        $gateway = $this->container->make($gatewayClass);

        if (!$gateway instanceof PaymentGatewayInterface) {
            throw new InvalidArgumentException(
                "Gateway class '{$gatewayClass}' must implement PaymentGatewayInterface."
            );
        }

        return $gateway;
    }

    /**
     * Register a new payment gateway mapping
     *
     * @param string $method Payment method identifier
     * @param string $gatewayClass Fully qualified gateway class name
     * @return void
     */
    public function register(string $method, string $gatewayClass): void
    {
        $this->gateways[$method] = $gatewayClass;
    }
}
