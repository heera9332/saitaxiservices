<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Post;
use App\Models\TourManagement;
use App\Models\TourPackage;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Return summary metrics and recent bookings for the admin dashboard.
     */
    public function index(): JsonResponse
    {
        $recentBookings = Booking::query()
            ->with('car')
            ->latest()
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $totalRevenue = (float) Booking::query()
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Completed])
            ->sum('fare');

        return response()->json([
            'stats' => [
                'total_bookings' => Booking::query()->count(),
                'pending_bookings' => Booking::query()->where('status', BookingStatus::Pending)->count(),
                'active_cars' => Car::query()->active()->count(),
                'tour_packages' => TourPackage::query()->count(),
                'tour_enquiries' => TourManagement::query()->count(),
                'published_posts' => Post::query()->where('post_type', 'post')->published()->count(),
                'confirmed_revenue' => round($totalRevenue, 2),
            ],
            'recent_bookings' => BookingResource::collection($recentBookings),
        ]);
    }
}
