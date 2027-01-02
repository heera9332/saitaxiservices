<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Post;
use App\Models\TourPackage;
use App\Support\ThemeSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class WebsiteController extends Controller
{
    /**
     * Render the public HTML/JS/Tailwind taxi website.
     */
    public function index(): View
    {
        try {
            $cars = Car::query()->active()->orderBy('sort_order')->get();
            $tourPackages = TourPackage::query()->with(['itineraries', 'inclusions'])->latest()->limit(6)->get();
            $pages = Post::query()->where('post_type', 'page')->published()->orderBy('title')->get(['slug', 'title']);
            $posts = Post::query()->where('post_type', 'post')->with('category')->published()->latest('published_at')->limit(6)->get();
        } catch (Throwable) {
            $cars = collect();
            $tourPackages = collect();
            $pages = collect();
            $posts = collect();
        }

        return view('website.home', [
            'cars' => $cars,
            'tourPackages' => $tourPackages,
            'pages' => $pages,
            'posts' => $posts,
            'websiteThemeCss' => ThemeSettings::toCss('website'),
            'websiteTheme' => ThemeSettings::get('website'),
        ]);
    }

    public function post(string $slug): View
    {
        $post = Post::query()->published()->where('slug', $slug)
            ->when(request()->routeIs('posts.show'), fn (Builder $query): Builder => $query->where('post_type', 'post'))
            ->firstOrFail();

        return view('website.post', [
            'post' => $post,
            'websiteThemeCss' => ThemeSettings::toCss('website'),
            'websiteTheme' => ThemeSettings::get('website'),
        ]);
    }

    /**
     * Render the React + Vite + shadcn admin panel SPA shell.
     */
    public function admin(): View
    {
        return view('admin', [
            'adminThemeCss' => ThemeSettings::toCss('admin'),
            'adminTheme' => ThemeSettings::get('admin'),
        ]);
    }
}
