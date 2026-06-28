<?php

namespace Tests\Unit;

use App\Contracts\PaymentRepositoryInterface;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private PaymentRepositoryInterface $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app(PaymentRepositoryInterface::class);
    }

    /** @test */
    public function it_creates_a_payment_record()
    {
        $order = Order::factory()->create();
        
        $paymentData = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'payment_status' => PaymentStatus::SUCCESSFUL,
            'amount' => 100.00,
            'transaction_id' => 'txn_12345',
            'payment_details' => [
                'card_last_four' => '1234',
                'card_brand' => 'visa',
            ],
        ];

        $payment = $this->repository->create($paymentData);

        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertEquals($order->id, $payment->order_id);
        $this->assertEquals('credit_card', $payment->payment_method->value);
        $this->assertEquals('100.00', $payment->amount);
        $this->assertEquals('txn_12345', $payment->transaction_id);
        $this->assertEquals(PaymentStatus::SUCCESSFUL, $payment->payment_status);
    }

    /** @test */
    public function it_finds_a_payment_by_id()
    {
        $order = Order::factory()->create();
        $payment = Payment::factory()->create([
            'order_id' => $order->id,
            'payment_method' => 'paypal',
        ]);

        $foundPayment = $this->repository->find($payment->id);

        $this->assertNotNull($foundPayment);
        $this->assertEquals($payment->id, $foundPayment->id);
        $this->assertEquals('paypal', $foundPayment->payment_method->value);
    }

    /** @test */
    public function it_returns_null_when_payment_is_not_found()
    {
        $foundPayment = $this->repository->find(9999);

        $this->assertNull($foundPayment);
    }

    /** @test */
    public function it_finds_all_payments_for_a_specific_order()
    {
        $order1 = Order::factory()->create();
        $order2 = Order::factory()->create();

        Payment::factory()->count(3)->create(['order_id' => $order1->id]);
        Payment::factory()->count(2)->create(['order_id' => $order2->id]);

        $order1Payments = $this->repository->findByOrder($order1->id);

        $this->assertCount(3, $order1Payments);
        $order1Payments->each(function ($payment) use ($order1) {
            $this->assertEquals($order1->id, $payment->order_id);
        });
    }

    /** @test */
    public function it_returns_empty_collection_when_order_has_no_payments()
    {
        $order = Order::factory()->create();

        $payments = $this->repository->findByOrder($order->id);

        $this->assertCount(0, $payments);
    }

    /** @test */
    public function it_paginates_payment_list()
    {
        $order = Order::factory()->create();
        Payment::factory()->count(20)->create(['order_id' => $order->id]);

        $paginatedPayments = $this->repository->paginate(10);

        $this->assertInstanceOf(LengthAwarePaginator::class, $paginatedPayments);
        $this->assertEquals(10, $paginatedPayments->count());
        $this->assertEquals(20, $paginatedPayments->total());
        $this->assertEquals(2, $paginatedPayments->lastPage());
        $this->assertEquals(1, $paginatedPayments->currentPage());
    }

    /** @test */
    public function it_uses_default_per_page_value_when_not_specified()
    {
        $order = Order::factory()->create();
        Payment::factory()->count(20)->create(['order_id' => $order->id]);

        $paginatedPayments = $this->repository->paginate();

        $this->assertEquals(15, $paginatedPayments->perPage());
    }

    /** @test */
    public function it_ensures_payment_details_are_encrypted()
    {
        $order = Order::factory()->create();
        
        $paymentData = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'payment_status' => PaymentStatus::SUCCESSFUL,
            'amount' => 50.00,
            'payment_details' => [
                'card_number' => '4532015112830366',
                'cvv' => '123',
            ],
        ];

        $payment = $this->repository->create($paymentData);

        // Retrieve raw database value
        $rawPayment = DB::table('payments')->where('id', $payment->id)->first();
        
        // Raw value should be encrypted (not plain JSON)
        $this->assertStringNotContainsString('4532015112830366', $rawPayment->payment_details);
        
        // But model accessor should decrypt it
        $this->assertEquals('4532015112830366', $payment->payment_details['card_number']);
    }
}
