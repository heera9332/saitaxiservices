<?php

namespace App\Http\Controllers\Api;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\CarResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\TourPackageResource;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Post;
use App\Models\TourPackage;
use App\Support\ThemeSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PublicController extends Controller
{
    /**
     * Return public website configuration including active fleet, tours, posts, and shadcn theme tokens.
     */
    public function config(): JsonResponse
    {
        $cars = Car::query()->active()->orderBy('sort_order')->get();
        $tourPackages = TourPackage::query()->with(['itineraries', 'inclusions', 'exclusions'])->latest()->get();
        $posts = Post::query()->with('category')->published()->latest('published_at')->limit(12)->get();

        return response()->json([
            'app_name' => config('app.name'),
            'theme' => ThemeSettings::get('website'),
            'cars' => CarResource::collection($cars),
            'tour_packages' => TourPackageResource::collection($tourPackages),
            'posts' => PostResource::collection($posts),
        ]);
    }

    /**
     * Create a new taxi booking from the public website using bosstaxitravels fare calculation.
     */
    public function storeBooking(StoreBookingRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $car = isset($validated['car_id']) ? Car::query()->find($validated['car_id']) : null;

        $tripType = (string) $validated['trip_type'];
        $distanceKm = isset($validated['distance_km']) ? (float) $validated['distance_km'] : 0.0;
        $durationHours = isset($validated['duration_hours']) ? (float) $validated['duration_hours'] : 0.0;

        if ($car) {
            $estimate = $car->estimateTrip($tripType, $distanceKm, $durationHours);
            $totalDistance = $estimate['total_distance'];
            $fare = $estimate['fare'];
        } else {
            $totalDistance = $tripType === 'round_trip' ? $distanceKm * 2 : $distanceKm;
            $fare = $tripType === 'local'
                ? max(300.0, round(($durationHours > 0 ? $durationHours : 1) * 250.0))
                : max(300.0, round($totalDistance * ($tripType === 'round_trip' ? 12.0 : 16.0)));
        }

        $booking = Booking::query()->create([
            ...$validated,
            'car_id' => $car?->id,
            'vehicle_type' => $validated['vehicle_type'] ?? $car?->car_name,
            'distance_km' => $distanceKm > 0 ? $distanceKm : null,
            'duration_hours' => $durationHours > 0 ? $durationHours : null,
            'total_distance' => $totalDistance > 0 ? $totalDistance : null,
            'fare' => $fare,
            'status' => BookingStatus::Pending,
            'payment_method' => $validated['payment_method'] ?? PaymentMethod::Cod->value,
            'payment_status' => 'pending',
        ]);

        $booking->load('car');

        return (new BookingResource($booking))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Track a booking by its public booking number.
     */
    public function trackBooking(string $bookingNo): JsonResponse
    {
        $booking = Booking::query()
            ->with('car')
            ->where('booking_no', strtoupper($bookingNo))
            ->firstOrFail();

        return response()->json([
            'data' => [
                'booking_no' => $booking->booking_no,
                'status' => $booking->status?->value,
                'pickup_location' => $booking->pickup_location,
                'drop_location' => $booking->drop_location,
                'ride_date' => $booking->ride_date?->format('Y-m-d'),
                'ride_time' => $booking->ride_time,
                'return_date' => $booking->return_date?->format('Y-m-d'),
                'trip_type' => $booking->trip_type?->value,
                'vehicle_type' => $booking->vehicle_type ?? $booking->car?->car_name,
                'driver_name' => $booking->driver_name,
                'driver_phone' => $booking->driver_phone,
                'fare' => (float) $booking->fare,
                'payment_method' => $booking->payment_method?->value,
                'payment_status' => $booking->payment_status,
            ],
        ]);
    }
}
