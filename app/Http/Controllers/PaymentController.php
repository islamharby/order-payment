<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProcessPaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Process a payment for an order.
     *
     * @param ProcessPaymentRequest $request
     * @return JsonResponse
     */
    public function process(ProcessPaymentRequest $request): JsonResponse
    {
        $order = Order::where('user_id', auth()->id())
            ->findOrFail($request->order_id);

        try {
            $payment = $this->paymentService->processPayment(
                $order,
                $request->payment_method,
                $request->except(['order_id', 'payment_method'])
            );

            $payment->load('order');

            return response()->json([
                'success' => true,
                'message' => 'Payment processed successfully',
                'data' => $payment,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Display a listing of payments.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with('order')
            ->whereHas('order', function ($q) {
                $q->where('user_id', auth()->id());
            });

        // Filter by order_id if provided
        if ($request->has('order_id')) {
            $validator = Validator::make($request->all(), [
                'order_id' => 'integer|exists:orders,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation errors',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $query->where('order_id', $request->order_id);
        }

        $payments = $query->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $payments,
        ]);
    }

    /**
     * Display the specified payment.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $payment = Payment::with('order')
            ->whereHas('order', function ($q) {
                $q->where('user_id', auth()->id());
            })
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $payment,
        ]);
    }
}
