<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGlobalSettingsRequest;
use App\Models\Setting;
use App\Support\GlobalSettings;
use Illuminate\Http\JsonResponse;

class GlobalSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(GlobalSettings::get());
    }

    public function update(UpdateGlobalSettingsRequest $request): JsonResponse
    {
        Setting::putValue('global', $request->validated());

        return $this->show();
    }
}
