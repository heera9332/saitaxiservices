<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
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
        $query = Booking::query()->with('car')->latest()->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($builder) use ($search): void {
                $builder->where('booking_no', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('pickup_location', 'like', "%{$search}%")
                    ->orWhere('drop_location', 'like', "%{$search}%");
            });
        }

        $perPage = max(1, min(100, $request->integer('per_page', 20)));

        return BookingResource::collection($query->paginate($perPage)->withQueryString());
    }

    /**
     * Return customer and driver user options for booking forms.
     */
    public function options(): JsonResponse
    {
        $customers = User::query()
            ->where('role', UserRole::Customer)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone']);

        $drivers = User::query()
            ->where('role', UserRole::Driver)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone']);

        return response()->json([
            'customers' => $customers,
            'drivers' => $drivers,
        ]);
    }

    /**
     * Store a newly created booking.
     */
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $customer = isset($validated['customer_id'])
            ? User::query()->where('role', UserRole::Customer)->find($validated['customer_id'])
            : null;
        $driver = isset($validated['driver_id'])
            ? User::query()->where('role', UserRole::Driver)->find($validated['driver_id'])
            : null;
        $car = isset($validated['car_id']) ? Car::query()->find($validated['car_id']) : null;
        $tripType = (string) $validated['trip_type'];
        $distanceKm = isset($validated['distance_km']) ? (float) $validated['distance_km'] : 0.0;
        $durationHours = isset($validated['duration_hours']) ? (float) $validated['duration_hours'] : 0.0;

        $estimate = $car
            ? $car->estimateTrip($tripType, $distanceKm, $durationHours)
            : ['total_distance' => $distanceKm, 'fare' => max(300.0, round($distanceKm * 16.0))];

        $booking = Booking::query()->create([
            ...$validated,
            'customer_id' => $customer?->id,
            'name' => $customer?->name ?? ($validated['name'] ?? null),
            'phone' => $customer?->phone ?? ($validated['phone'] ?? null),
            'email' => $customer?->email ?? ($validated['email'] ?? null),
            'driver_id' => $driver?->id,
            'driver_name' => $driver?->name ?? ($validated['driver_name'] ?? null),
            'driver_phone' => $driver?->phone ?? ($validated['driver_phone'] ?? null),
            'car_id' => $car?->id,
            'vehicle_type' => $validated['vehicle_type'] ?? $car?->car_name,
            'total_distance' => $estimate['total_distance'] > 0 ? $estimate['total_distance'] : null,
            'fare' => $estimate['fare'],
            'status' => BookingStatus::Confirmed,
            'payment_method' => $validated['payment_method'] ?? PaymentMethod::Cod->value,
            'payment_status' => 'pending',
        ]);

        $booking->load('car');

        return (new BookingResource($booking))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified booking.
     */
    public function show(Booking $booking): BookingResource
    {
        $booking->load('car');

        return new BookingResource($booking);
    }

    /**
     * Update the specified booking.
     */
    public function update(UpdateBookingRequest $request, Booking $booking): BookingResource
    {
        $validated = $request->validated();

        if (array_key_exists('customer_id', $validated)) {
            $customer = $validated['customer_id']
                ? User::query()->where('role', UserRole::Customer)->find($validated['customer_id'])
                : null;
            $validated['name'] = $customer?->name;
            $validated['phone'] = $customer?->phone;
            $validated['email'] = $customer?->email;
        }

        if (array_key_exists('driver_id', $validated)) {
            $driver = $validated['driver_id']
                ? User::query()->where('role', UserRole::Driver)->find($validated['driver_id'])
                : null;
            $validated['driver_name'] = $driver?->name;
            $validated['driver_phone'] = $driver?->phone;
        }

        $booking->update($validated);
        $booking->load('car');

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
