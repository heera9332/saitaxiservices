<?php

namespace App\Http\Controllers\Api;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\VehicleTypeResource;
use App\Models\Booking;
use App\Models\VehicleType;
use App\Support\ThemeSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PublicController extends Controller
{
    /**
     * Return public website configuration including active fleet and shadcn theme tokens.
     */
    public function config(): JsonResponse
    {
        $vehicleTypes = VehicleType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'app_name' => config('app.name'),
            'theme' => ThemeSettings::get('website'),
            'vehicle_types' => VehicleTypeResource::collection($vehicleTypes),
        ]);
    }

    /**
     * Create a new taxi booking from the public website.
     */
    public function storeBooking(StoreBookingRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $vehicleType = VehicleType::query()->findOrFail($validated['vehicle_type_id']);
        $distanceKm = isset($validated['distance_km']) ? (float) $validated['distance_km'] : 15.0;

        $booking = Booking::query()->create([
            ...$validated,
            'distance_km' => $distanceKm,
            'estimated_fare' => $vehicleType->estimateFare($distanceKm),
            'status' => BookingStatus::Pending,
        ]);

        $booking->load(['vehicleType', 'driver']);

        return (new BookingResource($booking))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Track a booking by its public booking code.
     */
    public function trackBooking(string $bookingCode): JsonResponse
    {
        $booking = Booking::query()
            ->with(['vehicleType', 'driver'])
            ->where('booking_code', strtoupper($bookingCode))
            ->firstOrFail();

        return response()->json([
            'data' => [
                'booking_code' => $booking->booking_code,
                'status' => $booking->status?->value,
                'pickup_location' => $booking->pickup_location,
                'dropoff_location' => $booking->dropoff_location,
                'pickup_at' => $booking->pickup_at?->toIso8601String(),
                'trip_type' => $booking->trip_type?->value,
                'estimated_fare' => (float) $booking->estimated_fare,
                'vehicle_type' => $booking->vehicleType?->name,
                'driver' => $booking->driver ? [
                    'name' => $booking->driver->name,
                    'vehicle_number' => $booking->driver->vehicle_number,
                    'vehicle_model' => $booking->driver->vehicle_model,
                ] : null,
            ],
        ]);
    }
}
