<?php

use App\Enums\BookingStatus;
use App\Enums\TripType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('booking_code')->unique();
            $table->string('customer_name');
            $table->string('customer_phone')->index();
            $table->string('customer_email')->nullable();
            $table->string('pickup_location');
            $table->string('dropoff_location');
            $table->dateTime('pickup_at')->index();
            $table->string('trip_type')->default(TripType::OneWay->value);
            $table->foreignId('vehicle_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('passengers')->default(1);
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->decimal('estimated_fare', 10, 2)->default(0);
            $table->string('status')->default(BookingStatus::Pending->value)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
