<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Collection;

class GlobalSettings
{
    /** @return array{pages: Collection<int, Post>, home_page_id: ?int, blog_page_id: ?int} */
    public static function get(): array
    {
        $settings = Setting::getValue('global', []);
        $pages = Post::query()->published()->where('post_type', 'page')
            ->orderBy('title')->get(['id', 'title', 'slug']);

        return [
            'pages' => $pages,
            'home_page_id' => $pages->find($settings['home_page_id'] ?? null)?->id,
            'blog_page_id' => $pages->find($settings['blog_page_id'] ?? null)?->id,
        ];
    }
}
