<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uploaded_by', 'path', 'file_name', 'mime_type', 'size', 'width', 'height', 'title', 'alt_text', 'caption', 'description'])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    protected $table = 'media';

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function url(): string
    {
        return '/storage/'.$this->path;
    }

    public function isInUse(): bool
    {
        $urls = [$this->url(), url($this->url())];

        return Car::query()->whereIn('car_image', $urls)->exists()
            || Post::query()->whereIn('featured_image', $urls)->orWhere('content', 'like', '%'.$this->url().'%')->exists()
            || TourPackage::query()->whereIn('featured_image', $urls)->orWhereIn('banner_image', $urls)->exists()
            || User::query()->whereIn('profile_image', $urls)->exists();
    }
}
