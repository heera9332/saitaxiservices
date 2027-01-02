<?php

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
        Schema::table('bookings', function (Blueprint $table): void {
            $table->unsignedBigInteger('customer_id')->nullable()->after('booking_no');
            $table->unsignedBigInteger('driver_id')->nullable()->after('vehicle_type');

            $table->foreign('customer_id', 'travel_bookings_customer_id_foreign')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->foreign('driver_id', 'travel_bookings_driver_id_foreign')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign('travel_bookings_driver_id_foreign');
            $table->dropForeign('travel_bookings_customer_id_foreign');
            $table->dropColumn(['driver_id', 'customer_id']);
        });
    }
};
