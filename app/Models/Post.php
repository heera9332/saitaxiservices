<?php

namespace App\Models;

use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'post_type',
    'category_id',
    'title',
    'slug',
    'excerpt',
    'status',
    'content',
    'featured_image',
    'meta_title',
    'meta_description',
    'published_at',
])]
class Post extends Model
{
    public const RESERVED_SLUGS = ['admin', 'up', 'api', 'storage', 'build', 'checkout'];

    /** @use HasFactory<PostFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    /**
     * Category that owns the post.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Scope query to published posts.
     *
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $builder): void {
                $builder->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    /**
     * Scope query to filter by category ID or slug.
     *
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function scopeOfCategory(Builder $query, int|string $categoryIdOrSlug): Builder
    {
        if (is_numeric($categoryIdOrSlug)) {
            return $query->where('category_id', (int) $categoryIdOrSlug);
        }

        return $query->whereHas('category', function (Builder $builder) use ($categoryIdOrSlug): void {
            $builder->where('slug', $categoryIdOrSlug);
        });
    }
}
