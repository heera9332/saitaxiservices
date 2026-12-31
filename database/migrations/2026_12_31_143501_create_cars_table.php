<?php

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
        Schema::create('cars', function (Blueprint $table): void {
            $table->id();
            $table->string('car_name');
            $table->string('slug')->unique();
            $table->string('car_image')->nullable();
            $table->integer('passengers')->default(4);
            $table->integer('bags')->default(2);
            $table->string('ac_type')->nullable();
            $table->string('fuel_type')->nullable();
            $table->decimal('price_per_km', 10, 2)->nullable();
            $table->decimal('price_per_km_one_way', 10, 2)->nullable();
            $table->decimal('price_per_hour', 10, 2)->nullable();
            $table->decimal('base_fare', 10, 2)->nullable();
            $table->string('car_model')->nullable();
            $table->string('transmission_type')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_featured')->default(true);
            $table->boolean('status')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        if (Schema::hasTable('vehicle_types')) {
            DB::table('cars')->insertUsing([
                'id', 'car_name', 'slug', 'passengers', 'bags', 'base_fare', 'price_per_km',
                'price_per_km_one_way', 'description', 'status', 'sort_order', 'created_at', 'updated_at',
            ], DB::table('vehicle_types')->select([
                'id', 'name', 'slug', 'capacity', 'luggage_capacity', 'base_fare', 'per_km_rate',
                'per_km_rate', 'description', 'is_active', 'sort_order', 'created_at', 'updated_at',
            ]));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cars');
    }
};
