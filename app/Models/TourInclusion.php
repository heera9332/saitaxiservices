<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tour_package_id',
    'item',
])]
class TourInclusion extends Model
{
    protected $table = 'tour_inclusions';

    /**
     * Parent tour package.
     *
     * @return BelongsTo<TourPackage, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(TourPackage::class, 'tour_package_id');
    }
}
