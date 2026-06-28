<?php

namespace App\Services;

use App\Contracts\PaymentGatewayFactoryInterface;
use App\Contracts\PaymentRepositoryInterface;
use App\Contracts\PaymentServiceInterface;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class PaymentService implements PaymentServiceInterface
{
    /**
     * Payment repository instance
     *
     * @var PaymentRepositoryInterface
     */
    protected PaymentRepositoryInterface $paymentRepository;

    /**
     * Payment gateway factory instance
     *
     * @var PaymentGatewayFactoryInterface
     */
    protected PaymentGatewayFactoryInterface $gatewayFactory;

    /**
     * Create a new PaymentService instance
     *
     * @param PaymentRepositoryInterface $paymentRepository Payment repository
     * @param PaymentGatewayFactoryInterface $gatewayFactory Payment gateway factory
     */
    public function __construct(
        PaymentRepositoryInterface $paymentRepository,
        PaymentGatewayFactoryInterface $gatewayFactory
    ) {
        $this->paymentRepository = $paymentRepository;
        $this->gatewayFactory = $gatewayFactory;
    }

    /**
     * Process a payment for an order
     *
     * Validates that the order status is "pending" before processing.
     * Selects the appropriate payment gateway based on payment_method.
     * Stores the payment record with status based on gateway response.
     * Automatically confirms the order if payment is successful.
     *
     * @param array $data Payment data including order_id, payment_method, payment_details
     * @return Payment Created payment record
     * @throws InvalidArgumentException If order status is not valid or order not found
     */
    public function processPayment(array $data): Payment
    {
        // Retrieve the order
        $order = Order::find($data['order_id']);

        if (!$order) {
            throw new InvalidArgumentException('Order not found.');
        }

        // Validate order status is "pending" (not cancelled or confirmed)
        if ($order->status !== OrderStatus::PENDING) {
            $statusValue = $order->status->value;
            
            if ($order->status === OrderStatus::CANCELLED) {
                throw new InvalidArgumentException(
                    'Cannot process payment for a cancelled order. Please create a new order.'
                );
            }
            
            if ($order->status === OrderStatus::CONFIRMED) {
                throw new InvalidArgumentException(
                    'This order has already been confirmed. Please check existing payments.'
                );
            }
            
            throw new InvalidArgumentException(
                'Payment can only be processed for pending orders. Current status: ' . $statusValue
            );
        }

        // Check if order was already paid successfully
        $existingSuccessfulPayment = $this->paymentRepository
            ->findByOrder($order->id)
            ->where('payment_status', PaymentStatus::SUCCESSFUL)
            ->first();

        if ($existingSuccessfulPayment) {
            throw new InvalidArgumentException('This order has already been paid successfully.');
        }

        // Select appropriate gateway based on payment method
        $gateway = $this->gatewayFactory->make($data['payment_method']);

        // Process payment through the gateway
        $gatewayResult = $gateway->process($order, $data['payment_details']);

        // Determine payment status based on gateway response
        $paymentStatus = $gatewayResult['status'] === 'successful' 
            ? PaymentStatus::SUCCESSFUL 
            : PaymentStatus::FAILED;

        // Prepare payment data for storage
        $paymentData = [
            'order_id' => $order->id,
            'payment_method' => $data['payment_method'],
            'payment_status' => $paymentStatus,
            'amount' => $order->total,
            'transaction_id' => $gatewayResult['transaction_id'],
            'payment_details' => $data['payment_details'],
            'gateway_response' => $gatewayResult['gateway_response'],
        ];

        // Store payment record
        $payment = $this->paymentRepository->create($paymentData);

        // If payment was successful, automatically confirm the order
        if ($paymentStatus === PaymentStatus::SUCCESSFUL) {
            $order->status = OrderStatus::CONFIRMED;
            $order->save();
        }
        
        // Refresh to ensure all attributes are loaded
        return $payment->fresh();
    }

    /**
     * Retrieve a single payment by ID
     *
     * @param int $id Payment ID
     * @return Payment|null Payment record or null if not found
     */
    public function getPayment(int $id): ?Payment
    {
        return $this->paymentRepository->find($id);
    }

    /**
     * Retrieve paginated list of all payments
     *
     * @param int $perPage Number of items per page
     * @return LengthAwarePaginator Paginated payments
     */
    public function getPayments(int $perPage = 15): LengthAwarePaginator
    {
        return $this->paymentRepository->paginate($perPage);
    }

    /**
     * Retrieve all payments for a specific order
     *
     * @param int $orderId Order ID
     * @return Collection Collection of payments
     */
    public function getOrderPayments(int $orderId): Collection
    {
        return $this->paymentRepository->findByOrder($orderId);
    }
}
