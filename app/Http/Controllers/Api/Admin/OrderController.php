<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderNoteRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Order::query()
            ->with(['billingAddress', 'booking'])
            ->latest()
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->string('payment_method')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($builder) use ($search): void {
                $builder->where('order_number', 'like', "%{$search}%")
                    ->orWhere('billing_email', 'like', "%{$search}%")
                    ->orWhere('transaction_id', 'like', "%{$search}%")
                    ->orWhereHas('billingAddress', function ($addr) use ($search): void {
                        $addr->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $perPage = max(1, min(100, $request->integer('per_page', 20)));

        return OrderResource::collection($query->paginate($perPage)->withQueryString());
    }

    public function show(Order $order): OrderResource
    {
        $order->load(['booking', 'billingAddress', 'shippingAddress', 'items.meta', 'meta', 'notes']);

        return new OrderResource($order);
    }

    public function update(UpdateOrderRequest $request, Order $order): OrderResource
    {
        $validated = $request->validated();

        if (array_key_exists('customer_note', $validated)) {
            $order->update(['customer_note' => $validated['customer_note']]);
        }

        $newStatus = isset($validated['status']) ? OrderStatus::from($validated['status']) : $order->status;
        $newPaymentStatus = isset($validated['payment_status'])
            ? OrderPaymentStatus::from($validated['payment_status'])
            : null;

        $updated = $this->orders->updateStatus($order, $newStatus, $request->user(), $newPaymentStatus);

        return new OrderResource($updated);
    }

    public function storeNote(StoreOrderNoteRequest $request, Order $order): JsonResponse
    {
        $validated = $request->validated();
        $note = $order->addNote(
            $validated['content'],
            $request->user(),
            (bool) ($validated['is_customer_note'] ?? false),
        );

        return response()->json([
            'data' => [
                'id' => $note->id,
                'author_name' => $note->author_name,
                'content' => $note->content,
                'is_customer_note' => $note->is_customer_note,
                'created_at' => $note->created_at?->toIso8601String(),
            ],
        ], Response::HTTP_CREATED);
    }

    public function destroy(Order $order): Response
    {
        $order->delete();

        return response()->noContent();
    }
}
