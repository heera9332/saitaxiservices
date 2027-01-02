<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Post;
use App\Models\Setting;
use App\Models\TourPackage;
use App\Support\GlobalSettings;
use App\Support\ThemeSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class WebsiteController extends Controller
{
    public function index(): View
    {
        try {
            $rawHomePageId = Setting::getValue('global', [])['home_page_id'] ?? null;
            $settings = GlobalSettings::get();
            $home = $rawHomePageId
                ? Post::query()->where('post_type', 'page')->find($rawHomePageId)
                : null;
        } catch (QueryException) {
            $settings = ['pages' => collect(), 'home_page_id' => null, 'blog_page_id' => null];
            $home = null;
        }

        if ($home && $home->id !== $settings['home_page_id']) {
            abort(404);
        }

        try {
            $cars = Car::query()->active()->orderBy('sort_order')->get();
            $tourPackages = TourPackage::query()->with(['itineraries', 'inclusions'])->latest()->limit(6)->get();
            $posts = Post::query()->where('post_type', 'post')->with('category')->published()->latest('published_at')->limit(6)->get();
        } catch (QueryException) {
            $cars = collect();
            $tourPackages = collect();
            $posts = collect();
        }

        return view('website.home', [
            ...$this->layout($settings),
            'cars' => $cars,
            'tourPackages' => $tourPackages,
            'posts' => $posts,
            'post' => $home,
            'blogPosts' => null,
        ]);
    }

    public function post(Request $request, string $slug): View|RedirectResponse
    {
        $post = Post::query()->published()->where('slug', $slug)
            ->whereIn('post_type', $request->routeIs('posts.show') ? ['post'] : ['post', 'page'])
            ->firstOrFail();
        $settings = GlobalSettings::get();

        if ($post->id === $settings['home_page_id']) {
            return redirect()->route('home');
        }

        return $this->renderContent($post, $settings);
    }

    /** @param array{pages: Collection, home_page_id: ?int, blog_page_id: ?int} $settings */
    private function renderContent(Post $post, array $settings): View
    {
        $blogPosts = $post->id === $settings['blog_page_id']
            ? Post::query()->published()->where('post_type', 'post')->latest('published_at')->latest('id')
                ->paginate(10, ['id', 'title', 'slug', 'excerpt', 'featured_image', 'published_at'])
            : null;

        $views = $post->post_type === 'page'
            ? ["website.pages.{$post->slug}", 'website.post']
            : ['website.post'];

        return view()->first($views, [
            ...$this->layout($settings),
            'post' => $post,
            'blogPosts' => $blogPosts,
        ]);
    }

    /**
     * @param  array{pages: Collection, home_page_id: ?int, blog_page_id: ?int}  $settings
     * @return array<string, mixed>
     */
    private function layout(array $settings): array
    {
        $blog = $settings['pages']->firstWhere('id', $settings['blog_page_id']);
        $bookingUrl = route('home');

        return [
            'pages' => $settings['pages'],
            'homePageId' => $settings['home_page_id'],
            'bookingUrl' => $bookingUrl,
            'blogUrl' => $blog ? route('content.show', $blog->slug) : $bookingUrl.'#guides',
            'websiteThemeCss' => ThemeSettings::toCss('website'),
            'websiteTheme' => ThemeSettings::get('website'),
        ];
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
