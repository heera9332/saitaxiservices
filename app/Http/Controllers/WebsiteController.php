<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Post;
use App\Models\TourPackage;
use App\Support\ThemeSettings;
use Illuminate\Contracts\View\View;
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
            $posts = Post::query()->with('category')->published()->latest('published_at')->limit(6)->get();
        } catch (Throwable) {
            $cars = collect();
            $tourPackages = collect();
            $posts = collect();
        }

        return view('website.home', [
            'cars' => $cars,
            'tourPackages' => $tourPackages,
            'posts' => $posts,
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
