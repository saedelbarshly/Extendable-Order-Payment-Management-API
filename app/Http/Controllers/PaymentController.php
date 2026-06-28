<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentServiceInterface;
use App\Http\Requests\PaymentStoreRequest;
use App\Http\Resources\PaymentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class PaymentController extends Controller
{
    protected PaymentServiceInterface $paymentService;

    public function __construct(PaymentServiceInterface $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Process a new payment
     *
     * @param PaymentStoreRequest $request
     * @return JsonResponse
     */
    public function store(PaymentStoreRequest $request): JsonResponse
    {
        try {
            $payment = $this->paymentService->processPayment($request->validated());

            return (new PaymentResource($payment))
                ->additional(['message' => 'Payment processed successfully.'])
                ->response()
                ->setStatusCode(201);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while processing the payment.',
            ], 500);
        }
    }

    /**
     * Get a single payment by ID
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $payment = $this->paymentService->getPayment($id);

        if (!$payment) {
            return response()->json([
                'message' => 'Payment not found.',
            ], 404);
        }

        return (new PaymentResource($payment))
            ->additional(['message' => 'Payment retrieved successfully.'])
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Get paginated list of payments
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // Validate pagination parameters
        $request->validate([
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $perPage = $request->input('per_page', 15);
        $payments = $this->paymentService->getPayments($perPage);

        return PaymentResource::collection($payments)
            ->additional([
                'message' => 'Payments retrieved successfully.',
                'pagination' => [
                    'current_page' => $payments->currentPage(),
                    'per_page' => $payments->perPage(),
                    'total' => $payments->total(),
                    'last_page' => $payments->lastPage(),
                    'from' => $payments->firstItem(),
                    'to' => $payments->lastItem(),
                ],
            ])
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Get all payments for a specific order
     *
     * @param int $orderId
     * @return JsonResponse
     */
    public function orderPayments(int $orderId): JsonResponse
    {
        $payments = $this->paymentService->getOrderPayments($orderId);

        return PaymentResource::collection($payments)
            ->additional(['message' => 'Order payments retrieved successfully.'])
            ->response()
            ->setStatusCode(200);
    }
}
