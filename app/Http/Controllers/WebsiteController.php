<?php

namespace App\Http\Controllers;

use App\Models\VehicleType;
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
            $vehicleTypes = VehicleType::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        } catch (Throwable) {
            $vehicleTypes = collect();
        }

        return view('website.home', [
            'vehicleTypes' => $vehicleTypes,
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
