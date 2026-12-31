<?php

namespace App\Models;

use Database\Factories\TourPackageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'duration',
    'location',
    'banner_image',
    'featured_image',
])]
class TourPackage extends Model
{
    /** @use HasFactory<TourPackageFactory> */
    use HasFactory;

    protected $table = 'tour_packages';

    /**
     * Day-by-day itinerary entries for this package.
     *
     * @return HasMany<TourItinerary, $this>
     */
    public function itineraries(): HasMany
    {
        return $this->hasMany(TourItinerary::class, 'tour_package_id')->orderBy('day_number');
    }

    /**
     * Items included in this tour package.
     *
     * @return HasMany<TourInclusion, $this>
     */
    public function inclusions(): HasMany
    {
        return $this->hasMany(TourInclusion::class, 'tour_package_id');
    }

    /**
     * Items excluded from this tour package.
     *
     * @return HasMany<TourExclusion, $this>
     */
    public function exclusions(): HasMany
    {
        return $this->hasMany(TourExclusion::class, 'tour_package_id');
    }
}
