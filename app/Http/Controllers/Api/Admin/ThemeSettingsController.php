<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateThemeSettingsRequest;
use App\Support\ThemeSettings;
use Illuminate\Http\JsonResponse;

class ThemeSettingsController extends Controller
{
    /**
     * Return stored admin & website themes plus built-in shadcn color presets.
     */
    public function show(): JsonResponse
    {
        return response()->json([
            'admin' => ThemeSettings::get('admin'),
            'website' => ThemeSettings::get('website'),
            'presets' => ThemeSettings::presets(),
        ]);
    }

    /**
     * Update the theme tokens for the requested scope ("admin" or "website").
     */
    public function update(UpdateThemeSettingsRequest $request, string $scope): JsonResponse
    {
        if (! in_array($scope, ['admin', 'website'], true)) {
            return response()->json(['message' => 'Invalid theme scope.'], 422);
        }

        $theme = ThemeSettings::save($scope, $request->validated());

        return response()->json([
            'scope' => $scope,
            'theme' => $theme,
            'message' => ucfirst($scope).' theme updated successfully.',
        ]);
    }

    /**
     * Reset a theme scope back to its default shadcn preset.
     */
    public function reset(string $scope): JsonResponse
    {
        if (! in_array($scope, ['admin', 'website'], true)) {
            return response()->json(['message' => 'Invalid theme scope.'], 422);
        }

        $theme = ThemeSettings::save($scope, ThemeSettings::defaultFor($scope));

        return response()->json([
            'scope' => $scope,
            'theme' => $theme,
            'message' => ucfirst($scope).' theme reset to defaults.',
        ]);
    }
}
