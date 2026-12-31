<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarRequest;
use App\Http\Resources\CarResource;
use App\Models\Car;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class CarController extends Controller
{
    /**
     * Display a listing of cars ordered by sort order.
     */
    public function index(): AnonymousResourceCollection
    {
        $cars = Car::query()
            ->withCount('bookings')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return CarResource::collection($cars);
    }

    /**
     * Store a newly created car.
     */
    public function store(StoreCarRequest $request): JsonResponse
    {
        $validated = $request->validated();
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['car_name']);
        }

        $car = Car::query()->create($validated);

        return (new CarResource($car))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified car.
     */
    public function show(Car $car): CarResource
    {
        $car->loadCount('bookings');

        return new CarResource($car);
    }

    /**
     * Update the specified car.
     */
    public function update(StoreCarRequest $request, Car $car): CarResource
    {
        $car->update($request->validated());
        $car->loadCount('bookings');

        return new CarResource($car);
    }

    /**
     * Remove the specified car.
     */
    public function destroy(Car $car): Response
    {
        $car->delete();

        return response()->noContent();
    }
}
