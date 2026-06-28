<?php

namespace App\Providers;

use App\Contracts\PaymentGatewayFactoryInterface;
use App\Services\CreditCardGateway;
use App\Services\PayPalGateway;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    /**
     * Register payment gateway services
     *
     * @return void
     */
    public function register(): void
    {
        // Bind individual gateway implementations to the service container
        $this->app->bind('payment.gateway.credit_card', CreditCardGateway::class);
        $this->app->bind('payment.gateway.paypal', PayPalGateway::class);
    }

    /**
     * Bootstrap payment gateway services
     *
     * @return void
     */
    public function boot(): void
    {
        // Register gateway mappings in the factory after all services are registered
        $factory = $this->app->make(PaymentGatewayFactoryInterface::class);
        
        // Register credit card gateway
        $factory->register('credit_card', CreditCardGateway::class);
        
        // Register PayPal gateway
        $factory->register('paypal', PayPalGateway::class);
    }
}
