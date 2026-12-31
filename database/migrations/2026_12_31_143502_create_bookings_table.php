<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\TripType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $upgrade = Schema::hasColumn('bookings', 'booking_code');
        $target = $upgrade ? 'travel_bookings' : 'bookings';

        Schema::create($target, function (Blueprint $table): void {
            $table->id();
            $table->string('booking_no')->unique();
            $table->string('name');
            $table->string('phone')->index();
            $table->string('email')->nullable();
            $table->string('pickup_location');
            $table->string('drop_location');
            $table->date('ride_date')->nullable()->index();
            $table->time('ride_time')->nullable();
            $table->date('return_date')->nullable();
            $table->time('return_time')->nullable();
            $table->foreignId('car_id')->nullable()->constrained('cars')->nullOnDelete();
            $table->string('vehicle_type')->nullable();
            $table->string('driver_name')->nullable();
            $table->string('driver_phone')->nullable();
            $table->string('trip_type')->default(TripType::OneWay->value);
            $table->text('note')->nullable();
            $table->string('disability_status')->nullable();
            $table->text('disability_note')->nullable();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->decimal('duration_hours', 5, 1)->nullable();
            $table->decimal('total_distance', 8, 2)->nullable();
            $table->decimal('fare', 10, 2)->default(0);
            $table->string('status')->default(BookingStatus::Pending->value)->index('travel_bookings_status_index');
            $table->string('payment_method')->nullable()->default(PaymentMethod::Cod->value);
            $table->string('payment_status')->nullable()->default('pending');
            $table->timestamps();
        });

        if ($upgrade) {
            $this->copyBookings();
            Schema::rename('bookings', 'legacy_bookings');
            Schema::rename('travel_bookings', 'bookings');
        }
    }

    private function copyBookings(): void
    {
        $source = DB::table('bookings as b')
            ->leftJoin('cars as c', 'c.id', '=', 'b.vehicle_type_id')
            ->leftJoin('drivers as d', 'd.id', '=', 'b.driver_id')
            ->select('b.id', 'b.booking_code', 'b.customer_name', 'b.customer_phone', 'b.customer_email',
                'b.pickup_location', 'b.dropoff_location', 'c.id as car_id', 'c.car_name', 'd.name', 'd.phone',
                'b.notes', 'b.distance_km', 'b.estimated_fare', 'b.created_at', 'b.updated_at')
            ->selectRaw('DATE(b.pickup_at), TIME(b.pickup_at)')
            ->selectRaw("CASE b.trip_type WHEN 'hourly' THEN 'local' WHEN 'airport' THEN 'one_way' ELSE b.trip_type END")
            ->selectRaw("CASE b.status WHEN 'assigned' THEN 'confirmed' ELSE b.status END");

        DB::table('travel_bookings')->insertUsing([
            'id', 'booking_no', 'name', 'phone', 'email', 'pickup_location', 'drop_location',
            'car_id', 'vehicle_type', 'driver_name', 'driver_phone', 'note', 'distance_km', 'fare',
            'created_at', 'updated_at', 'ride_date', 'ride_time', 'trip_type', 'status',
        ], $source);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
        if (Schema::hasTable('legacy_bookings')) {
            Schema::rename('legacy_bookings', 'bookings');
        }
    }
};
