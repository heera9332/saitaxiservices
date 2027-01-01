<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTourManagementRequest;
use App\Models\TourManagement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;

class TourManagementController extends Controller
{
    /**
     * Display a listing of tour management enquiries.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = TourManagement::query()->latest()->orderByDesc('id');

        if ($request->filled('booking_status')) {
            $query->where('booking_status', $request->string('booking_status')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($builder) use ($search): void {
                $builder->where('client_name', 'like', "%{$search}%")
                    ->orWhere('contact_number', 'like', "%{$search}%")
                    ->orWhere('package_details', 'like', "%{$search}%")
                    ->orWhere('client_city', 'like', "%{$search}%")
                    ->orWhere('driver_name', 'like', "%{$search}%");
            });
        }

        $perPage = max(1, min(100, $request->integer('per_page', 20)));

        return JsonResource::collection($query->paginate($perPage)->withQueryString());
    }

    /**
     * Store a newly created tour management enquiry.
     */
    public function store(StoreTourManagementRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['total_balance_amount'] = $this->calculateBalance($validated);

        $record = TourManagement::query()->create($validated);

        return response()->json(['data' => $record], Response::HTTP_CREATED);
    }

    /**
     * Display the specified tour management record.
     */
    public function show(TourManagement $tourManagement): JsonResponse
    {
        return response()->json(['data' => $tourManagement]);
    }

    /**
     * Update the specified tour management record.
     */
    public function update(StoreTourManagementRequest $request, TourManagement $tourManagement): JsonResponse
    {
        $validated = $request->validated();
        $validated['total_balance_amount'] = $this->calculateBalance($validated, $tourManagement);

        $tourManagement->update($validated);

        return response()->json(['data' => $tourManagement->fresh()]);
    }

    /**
     * Remove the specified tour management record.
     */
    public function destroy(TourManagement $tourManagement): Response
    {
        $tourManagement->delete();

        return response()->noContent();
    }

    /**
     * Calculate remaining balance when total amount and advance payment are provided.
     *
     * @param  array<string, mixed>  $validated
     */
    private function calculateBalance(array $validated, ?TourManagement $existing = null): ?float
    {
        if (array_key_exists('total_balance_amount', $validated) && $validated['total_balance_amount'] !== null) {
            return (float) $validated['total_balance_amount'];
        }

        $total = $validated['total_amount'] ?? $existing?->total_amount;
        $advance = $validated['advance_payment_received'] ?? $existing?->advance_payment_received ?? 0;

        if ($total === null) {
            return null;
        }

        return round((float) $total - (float) $advance, 2);
    }
}
