<?php

namespace Tests\Unit;

use App\Contracts\PaymentGatewayInterface;
use App\Factories\PaymentGatewayFactory;
use App\Models\Order;
use Illuminate\Container\Container;
use InvalidArgumentException;
use Tests\TestCase;

class PaymentGatewayFactoryTest extends TestCase
{
    protected PaymentGatewayFactory $factory;
    protected Container $container;

    protected function setUp(): void
    {
        parent::setUp();
        $this->container = app();
        $this->factory = new PaymentGatewayFactory($this->container);
    }

    /**
     * Test that factory can register and create gateway instances.
     */
    public function test_registers_and_creates_gateway(): void
    {
        // Register a mock gateway
        $this->factory->register('test_gateway', MockPaymentGateway::class);

        // Create the gateway
        $gateway = $this->factory->make('test_gateway');

        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
        $this->assertInstanceOf(MockPaymentGateway::class, $gateway);
        $this->assertEquals('test_gateway', $gateway->getName());
    }

    /**
     * Test that factory throws exception for unregistered payment method.
     */
    public function test_throws_exception_for_unregistered_method(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Payment gateway for method 'unknown_method' is not registered.");

        $this->factory->make('unknown_method');
    }

    /**
     * Test that factory can register multiple gateways.
     */
    public function test_registers_multiple_gateways(): void
    {
        $this->factory->register('gateway_one', MockPaymentGateway::class);
        $this->factory->register('gateway_two', AnotherMockPaymentGateway::class);

        $gatewayOne = $this->factory->make('gateway_one');
        $gatewayTwo = $this->factory->make('gateway_two');

        $this->assertInstanceOf(MockPaymentGateway::class, $gatewayOne);
        $this->assertInstanceOf(AnotherMockPaymentGateway::class, $gatewayTwo);
    }

    /**
     * Test that factory uses Laravel container for dependency injection.
     */
    public function test_uses_container_for_dependency_injection(): void
    {
        // Bind a dependency in the container
        $this->container->bind(MockDependency::class, function () {
            return new MockDependency('injected_value');
        });

        // Register gateway that has dependencies
        $this->factory->register('gateway_with_deps', GatewayWithDependency::class);

        // Create the gateway
        $gateway = $this->factory->make('gateway_with_deps');

        $this->assertInstanceOf(GatewayWithDependency::class, $gateway);
        $this->assertEquals('injected_value', $gateway->getDependencyValue());
    }

    /**
     * Test that factory validates gateway implements correct interface.
     */
    public function test_throws_exception_for_invalid_gateway_class(): void
    {
        $this->factory->register('invalid_gateway', InvalidGatewayClass::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Gateway class 'Tests\Unit\InvalidGatewayClass' must implement PaymentGatewayInterface.");

        $this->factory->make('invalid_gateway');
    }
}

/**
 * Mock payment gateway for testing
 */
class MockPaymentGateway implements PaymentGatewayInterface
{
    public function process(Order $order, array $paymentDetails): array
    {
        return ['status' => 'success', 'transaction_id' => 'test_123'];
    }

    public function validate(array $paymentDetails): bool
    {
        return true;
    }

    public function refund(string $transactionId, float $amount): array
    {
        return ['status' => 'success'];
    }

    public function getName(): string
    {
        return 'test_gateway';
    }
}

/**
 * Another mock payment gateway for testing multiple registrations
 */
class AnotherMockPaymentGateway implements PaymentGatewayInterface
{
    public function process(Order $order, array $paymentDetails): array
    {
        return ['status' => 'success'];
    }

    public function validate(array $paymentDetails): bool
    {
        return true;
    }

    public function refund(string $transactionId, float $amount): array
    {
        return ['status' => 'success'];
    }

    public function getName(): string
    {
        return 'another_gateway';
    }
}

/**
 * Mock dependency for testing container injection
 */
class MockDependency
{
    public function __construct(public string $value)
    {
    }
}

/**
 * Gateway with dependency for testing container injection
 */
class GatewayWithDependency implements PaymentGatewayInterface
{
    public function __construct(protected MockDependency $dependency)
    {
    }

    public function getDependencyValue(): string
    {
        return $this->dependency->value;
    }

    public function process(Order $order, array $paymentDetails): array
    {
        return ['status' => 'success'];
    }

    public function validate(array $paymentDetails): bool
    {
        return true;
    }

    public function refund(string $transactionId, float $amount): array
    {
        return ['status' => 'success'];
    }

    public function getName(): string
    {
        return 'gateway_with_deps';
    }
}

/**
 * Invalid gateway class that doesn't implement PaymentGatewayInterface
 */
class InvalidGatewayClass
{
    // This class doesn't implement PaymentGatewayInterface
}
