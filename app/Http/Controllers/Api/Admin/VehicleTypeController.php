<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVehicleTypeRequest;
use App\Http\Requests\UpdateVehicleTypeRequest;
use App\Http\Resources\VehicleTypeResource;
use App\Models\VehicleType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class VehicleTypeController extends Controller
{
    /**
     * Display a listing of vehicle types.
     */
    public function index(): AnonymousResourceCollection
    {
        $vehicleTypes = VehicleType::query()
            ->withCount(['drivers', 'bookings'])
            ->orderBy('sort_order')
            ->get();

        return VehicleTypeResource::collection($vehicleTypes);
    }

    /**
     * Store a newly created vehicle type.
     */
    public function store(StoreVehicleTypeRequest $request): JsonResponse
    {
        $validated = $request->validated();
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $vehicleType = VehicleType::query()->create($validated);

        return (new VehicleTypeResource($vehicleType))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified vehicle type.
     */
    public function show(VehicleType $vehicleType): VehicleTypeResource
    {
        $vehicleType->loadCount(['drivers', 'bookings']);

        return new VehicleTypeResource($vehicleType);
    }

    /**
     * Update the specified vehicle type.
     */
    public function update(UpdateVehicleTypeRequest $request, VehicleType $vehicleType): VehicleTypeResource
    {
        $vehicleType->update($request->validated());
        $vehicleType->loadCount(['drivers', 'bookings']);

        return new VehicleTypeResource($vehicleType);
    }

    /**
     * Remove the specified vehicle type.
     */
    public function destroy(VehicleType $vehicleType): Response
    {
        $vehicleType->delete();

        return response()->noContent();
    }
}
