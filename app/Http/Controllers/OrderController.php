<?php

namespace App\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Http\Requests\OrderStoreRequest;
use App\Http\Requests\OrderUpdateRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    protected OrderServiceInterface $orderService;

    public function __construct(OrderServiceInterface $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * Create a new order
     *
     * @param OrderStoreRequest $request
     * @return JsonResponse
     */
    public function store(OrderStoreRequest $request): JsonResponse
    {
        $order = $this->orderService->createOrder($request->validated());

        return (new OrderResource($order))
            ->additional(['message' => 'Order created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update an existing order
     *
     * @param OrderUpdateRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(OrderUpdateRequest $request, int $id): JsonResponse
    {
        try {
            $order = $this->orderService->updateOrder($id, $request->validated());

            return (new OrderResource($order))
                ->additional(['message' => 'Order updated successfully.'])
                ->response()
                ->setStatusCode(200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Order not found.',
            ], 404);
        }
    }

    /**
     * Delete an order
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->orderService->deleteOrder($id);

            return response()->json(null, 204);
        } catch (\Exception $e) {
            if ($e->getCode() === 404) {
                return response()->json([
                    'message' => 'Order not found.',
                ], 404);
            }

            if ($e->getCode() === 409) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 409);
            }

            return response()->json([
                'message' => 'An error occurred while deleting the order.',
            ], 500);
        }
    }

    /**
     * Get a single order by ID
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $order = $this->orderService->getOrder($id);

        if (!$order) {
            return response()->json([
                'message' => 'Order not found.',
            ], 404);
        }

        return (new OrderResource($order))
            ->additional(['message' => 'Order retrieved successfully.'])
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Get paginated list of orders with optional filtering
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // Validate filter parameters
        $request->validate([
            'status' => 'nullable|string|in:pending,confirmed,cancelled',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $filters = [];
        if ($request->has('status')) {
            $filters['status'] = $request->input('status');
        }

        $perPage = $request->input('per_page', 15);
        $orders = $this->orderService->getOrders($filters, $perPage);

        return OrderResource::collection($orders)
            ->additional([
                'message' => 'Orders retrieved successfully.',
                'pagination' => [
                    'current_page' => $orders->currentPage(),
                    'per_page' => $orders->perPage(),
                    'total' => $orders->total(),
                    'last_page' => $orders->lastPage(),
                    'from' => $orders->firstItem(),
                    'to' => $orders->lastItem(),
                ],
            ])
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Cancel an order
     *
     * @param int $id
     * @return JsonResponse
     */
    public function cancel(int $id): JsonResponse
    {
        try {
            $order = $this->orderService->updateOrder($id, ['status' => 'cancelled']);

            return (new OrderResource($order))
                ->additional(['message' => 'Order cancelled successfully.'])
                ->response()
                ->setStatusCode(200);
        } catch (\Exception $e) {
            if ($e->getCode() === 404) {
                return response()->json([
                    'message' => 'Order not found.',
                ], 404);
            }

            if ($e->getCode() === 422) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }

            return response()->json([
                'message' => 'An error occurred while cancelling the order.',
            ], 500);
        }
    }
}
