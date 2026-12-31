<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\BookingStatus;
use App\Enums\DriverStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\VehicleType;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Return summary metrics and recent bookings for the admin dashboard.
     */
    public function index(): JsonResponse
    {
        $recentBookings = Booking::query()
            ->with(['vehicleType', 'driver'])
            ->latest()
            ->limit(6)
            ->get();

        $totalRevenue = (float) Booking::query()
            ->where('status', BookingStatus::Completed)
            ->sum('estimated_fare');

        return response()->json([
            'stats' => [
                'total_bookings' => Booking::query()->count(),
                'pending_bookings' => Booking::query()->where('status', BookingStatus::Pending)->count(),
                'active_drivers' => Driver::query()->where('status', DriverStatus::Available)->count(),
                'total_drivers' => Driver::query()->count(),
                'vehicle_types' => VehicleType::query()->where('is_active', true)->count(),
                'completed_revenue' => round($totalRevenue, 2),
            ],
            'recent_bookings' => BookingResource::collection($recentBookings),
        ]);
    }
}
