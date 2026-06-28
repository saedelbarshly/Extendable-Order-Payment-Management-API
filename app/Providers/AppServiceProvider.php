<?php

namespace App\Providers;

use App\Contracts\AuthServiceInterface;
use App\Contracts\OrderRepositoryInterface;
use App\Contracts\OrderServiceInterface;
use App\Contracts\PaymentGatewayFactoryInterface;
use App\Contracts\PaymentRepositoryInterface;
use App\Contracts\PaymentServiceInterface;
use App\Factories\PaymentGatewayFactory;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Services\CreditCardGateway;
use App\Services\JWTAuthService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AuthServiceInterface::class, JWTAuthService::class);
        $this->app->bind(OrderRepositoryInterface::class, OrderRepository::class);
        $this->app->bind(OrderServiceInterface::class, OrderService::class);
        $this->app->bind(PaymentRepositoryInterface::class, PaymentRepository::class);
        $this->app->bind(PaymentServiceInterface::class, PaymentService::class);
        
        // Register PaymentGatewayFactory as a singleton
        $this->app->singleton(PaymentGatewayFactoryInterface::class, PaymentGatewayFactory::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register payment gateways with the factory
        $factory = $this->app->make(PaymentGatewayFactoryInterface::class);
        $factory->register('credit_card', CreditCardGateway::class);
        $factory->register('paypal', \App\Services\PayPalGateway::class);
    }
}
