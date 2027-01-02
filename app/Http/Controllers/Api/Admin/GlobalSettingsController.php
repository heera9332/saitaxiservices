<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGlobalSettingsRequest;
use App\Models\Setting;
use App\Support\CompanySettings;
use App\Support\GlobalSettings;
use Illuminate\Http\JsonResponse;

class GlobalSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            ...GlobalSettings::get(),
            'company' => CompanySettings::get(),
        ]);
    }

    public function update(UpdateGlobalSettingsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        Setting::putValue('global', [
            'home_page_id' => $validated['home_page_id'],
            'blog_page_id' => $validated['blog_page_id'],
        ]);

        if (isset($validated['company'])) {
            CompanySettings::save($validated['company']);
        }

        return $this->show();
    }
}
