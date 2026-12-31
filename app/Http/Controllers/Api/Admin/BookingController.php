<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\VehicleType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BookingController extends Controller
{
    /**
     * Display a listing of bookings with optional status and search filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Booking::query()->with(['vehicleType', 'driver'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($builder) use ($search): void {
                $builder->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('pickup_location', 'like', "%{$search}%")
                    ->orWhere('dropoff_location', 'like', "%{$search}%");
            });
        }

        return BookingResource::collection($query->paginate(20));
    }

    /**
     * Store a newly created booking.
     */
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $vehicleType = VehicleType::query()->findOrFail($validated['vehicle_type_id']);
        $distanceKm = isset($validated['distance_km']) ? (float) $validated['distance_km'] : 15.0;

        $booking = Booking::query()->create([
            ...$validated,
            'distance_km' => $distanceKm,
            'estimated_fare' => $vehicleType->estimateFare($distanceKm),
            'status' => BookingStatus::Confirmed,
        ]);

        $booking->load(['vehicleType', 'driver']);

        return (new BookingResource($booking))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified booking.
     */
    public function show(Booking $booking): BookingResource
    {
        $booking->load(['vehicleType', 'driver']);

        return new BookingResource($booking);
    }

    /**
     * Update the specified booking.
     */
    public function update(UpdateBookingRequest $request, Booking $booking): BookingResource
    {
        $validated = $request->validated();

        if (array_key_exists('driver_id', $validated) && $validated['driver_id'] !== null && ! isset($validated['status'])) {
            $validated['status'] = BookingStatus::Assigned->value;
        }

        $booking->update($validated);
        $booking->load(['vehicleType', 'driver']);

        return new BookingResource($booking);
    }

    /**
     * Remove the specified booking.
     */
    public function destroy(Booking $booking): Response
    {
        $booking->delete();

        return response()->noContent();
    }
}
