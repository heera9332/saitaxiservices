<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDriverRequest;
use App\Http\Requests\UpdateDriverRequest;
use App\Http\Resources\DriverResource;
use App\Models\Driver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class DriverController extends Controller
{
    /**
     * Display a listing of drivers.
     */
    public function index(): AnonymousResourceCollection
    {
        $drivers = Driver::query()
            ->with('vehicleType')
            ->latest()
            ->get();

        return DriverResource::collection($drivers);
    }

    /**
     * Store a newly created driver.
     */
    public function store(StoreDriverRequest $request): JsonResponse
    {
        $driver = Driver::query()->create($request->validated());
        $driver->load('vehicleType');

        return (new DriverResource($driver))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified driver.
     */
    public function show(Driver $driver): DriverResource
    {
        $driver->load('vehicleType');

        return new DriverResource($driver);
    }

    /**
     * Update the specified driver.
     */
    public function update(UpdateDriverRequest $request, Driver $driver): DriverResource
    {
        $driver->update($request->validated());
        $driver->load('vehicleType');

        return new DriverResource($driver);
    }

    /**
     * Remove the specified driver.
     */
    public function destroy(Driver $driver): Response
    {
        $driver->delete();

        return response()->noContent();
    }
}
