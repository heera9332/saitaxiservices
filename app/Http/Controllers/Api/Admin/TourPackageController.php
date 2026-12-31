<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTourPackageRequest;
use App\Http\Resources\TourPackageResource;
use App\Models\TourPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class TourPackageController extends Controller
{
    /**
     * Display a listing of tour packages with itineraries, inclusions, and exclusions.
     */
    public function index(): AnonymousResourceCollection
    {
        $packages = TourPackage::query()
            ->with(['itineraries', 'inclusions', 'exclusions'])
            ->latest()
            ->get();

        return TourPackageResource::collection($packages);
    }

    /**
     * Store a newly created tour package along with nested relations.
     */
    public function store(StoreTourPackageRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $package = DB::transaction(function () use ($validated): TourPackage {
            $package = TourPackage::query()->create([
                'title' => $validated['title'],
                'duration' => $validated['duration'] ?? null,
                'location' => $validated['location'] ?? null,
                'banner_image' => $validated['banner_image'] ?? null,
                'featured_image' => $validated['featured_image'] ?? null,
            ]);

            $this->syncRelations($package, $validated);

            return $package;
        });

        $package->load(['itineraries', 'inclusions', 'exclusions']);

        return (new TourPackageResource($package))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified tour package.
     */
    public function show(TourPackage $tourPackage): TourPackageResource
    {
        $tourPackage->load(['itineraries', 'inclusions', 'exclusions']);

        return new TourPackageResource($tourPackage);
    }

    /**
     * Update the specified tour package and sync optional nested relations.
     */
    public function update(StoreTourPackageRequest $request, TourPackage $tourPackage): TourPackageResource
    {
        $validated = $request->validated();

        DB::transaction(function () use ($tourPackage, $validated): void {
            $tourPackage->update([
                'title' => $validated['title'],
                'duration' => $validated['duration'] ?? null,
                'location' => $validated['location'] ?? null,
                'banner_image' => $validated['banner_image'] ?? null,
                'featured_image' => $validated['featured_image'] ?? null,
            ]);

            $this->syncRelations($tourPackage, $validated, true);
        });

        $tourPackage->load(['itineraries', 'inclusions', 'exclusions']);

        return new TourPackageResource($tourPackage);
    }

    /**
     * Remove the specified tour package.
     */
    public function destroy(TourPackage $tourPackage): Response
    {
        $tourPackage->delete();

        return response()->noContent();
    }

    /**
     * Sync itinerary, inclusion, and exclusion rows when present in the payload.
     *
     * @param  array<string, mixed>  $validated
     */
    private function syncRelations(TourPackage $package, array $validated, bool $replace = false): void
    {
        if (array_key_exists('itineraries', $validated)) {
            if ($replace) {
                $package->itineraries()->delete();
            }
            foreach ($validated['itineraries'] ?? [] as $item) {
                $package->itineraries()->create([
                    'day_number' => $item['day_number'],
                    'title' => $item['title'],
                    'description' => $item['description'] ?? null,
                ]);
            }
        }

        if (array_key_exists('inclusions', $validated)) {
            if ($replace) {
                $package->inclusions()->delete();
            }
            foreach ($validated['inclusions'] ?? [] as $item) {
                if (trim($item) !== '') {
                    $package->inclusions()->create(['item' => trim($item)]);
                }
            }
        }

        if (array_key_exists('exclusions', $validated)) {
            if ($replace) {
                $package->exclusions()->delete();
            }
            foreach ($validated['exclusions'] ?? [] as $item) {
                if (trim($item) !== '') {
                    $package->exclusions()->create(['item' => trim($item)]);
                }
            }
        }
    }
}
