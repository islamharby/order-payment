<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Display a listing of orders.
     *
     * @param IndexOrderRequest $request
     * @return JsonResponse
     */
    public function index(IndexOrderRequest $request): JsonResponse
    {
        $query = Order::with(['items', 'payments'])
            ->where('user_id', auth()->id());

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    /**
     * Store a newly created order.
     *
     * @param StoreOrderRequest $request
     * @return JsonResponse
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            // Calculate total
            $total = 0;
            foreach ($request->items as $item) {
                $total += $item['quantity'] * $item['price'];
            }

            // Create order
            $order = Order::create([
                'user_id' => auth()->id(),
                'customer_name' => $request->customer_name,
                'customer_email' => $request->customer_email,
                'status' => 'confirmed',
                'total' => $total,
            ]);

            // Create order items
            foreach ($request->items as $item) {
                $order->items()->create([
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ]);
            }

            DB::commit();

            $order->load('items');

            return response()->json([
                'success' => true,
                'message' => 'Order created successfully',
                'data' => $order,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to create order',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified order.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $order = Order::with(['items', 'payments'])
            ->where('user_id', auth()->id())
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    /**
     * Update the specified order.
     *
     * @param UpdateOrderRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(UpdateOrderRequest $request, int $id): JsonResponse
    {
        $order = Order::where('user_id', auth()->id())->findOrFail($id);

        // Check if order has payments
        if ($order->hasPayments()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot update order with associated payments',
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Update order fields
            if ($request->has('customer_name')) {
                $order->customer_name = $request->customer_name;
            }
            if ($request->has('customer_email')) {
                $order->customer_email = $request->customer_email;
            }
            if ($request->has('status')) {
                $order->status = $request->status;
            }

            // Update items if provided
            if ($request->has('items')) {
                // Delete existing items
                $order->items()->delete();

                // Calculate new total
                $total = 0;
                foreach ($request->items as $item) {
                    $total += $item['quantity'] * $item['price'];
                }

                $order->total = $total;

                // Create new items
                foreach ($request->items as $item) {
                    $order->items()->create([
                        'product_name' => $item['product_name'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }
            }

            $order->save();
            DB::commit();

            $order->load('items');

            return response()->json([
                'success' => true,
                'message' => 'Order updated successfully',
                'data' => $order,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to update order',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified order.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $order = Order::where('user_id', auth()->id())->findOrFail($id);

        // Check if order has payments
        if ($order->hasPayments()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete order with associated payments',
            ], 422);
        }

        $order->delete();

        return response()->json([
            'success' => true,
            'message' => 'Order deleted successfully',
        ]);
    }
}
