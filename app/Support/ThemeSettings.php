<?php

namespace App\Support;

use App\Models\Setting;
use Throwable;

class ThemeSettings
{
    public const ADMIN_SETTING_KEY = 'theme.admin';

    public const WEBSITE_SETTING_KEY = 'theme.website';

    /**
     * Allowed shadcn-style CSS custom properties for themes.
     *
     * @var array<int, string>
     */
    public const BASE_TOKENS = [
        '--background',
        '--foreground',
        '--card',
        '--card-foreground',
        '--popover',
        '--popover-foreground',
        '--primary',
        '--primary-foreground',
        '--secondary',
        '--secondary-foreground',
        '--muted',
        '--muted-foreground',
        '--accent',
        '--accent-foreground',
        '--destructive',
        '--destructive-foreground',
        '--border',
        '--input',
        '--ring',
    ];

    /**
     * Additional sidebar CSS tokens used by the admin panel.
     *
     * @var array<int, string>
     */
    public const SIDEBAR_TOKENS = [
        '--sidebar',
        '--sidebar-foreground',
        '--sidebar-primary',
        '--sidebar-primary-foreground',
        '--sidebar-accent',
        '--sidebar-accent-foreground',
        '--sidebar-border',
        '--sidebar-ring',
    ];

    /**
     * Return all built-in shadcn-compatible color presets.
     *
     * @return array<string, array{label: string, swatch: string, light: array<string, string>, dark: array<string, string>}>
     */
    public static function presets(): array
    {
        return [
            'taxi-amber' => [
                'label' => 'Taxi Amber',
                'swatch' => '#f59e0b',
                'light' => self::buildPalette('#f59e0b', '#0f172a', '#ffffff', '#0f172a', '#f8fafc', '#e2e8f0'),
                'dark' => self::buildPalette('#fbbf24', '#0f172a', '#09090b', '#fafafa', '#18181b', '#27272a', true),
            ],
            'zinc' => [
                'label' => 'Zinc',
                'swatch' => '#18181b',
                'light' => self::buildPalette('#18181b', '#fafafa', '#ffffff', '#09090b', '#f4f4f5', '#e4e4e7'),
                'dark' => self::buildPalette('#fafafa', '#18181b', '#09090b', '#fafafa', '#18181b', '#27272a', true),
            ],
            'slate' => [
                'label' => 'Slate',
                'swatch' => '#0f172a',
                'light' => self::buildPalette('#0f172a', '#f8fafc', '#ffffff', '#020617', '#f1f5f9', '#e2e8f0'),
                'dark' => self::buildPalette('#f8fafc', '#0f172a', '#020617', '#f8fafc', '#0f172a', '#1e293b', true),
            ],
            'blue' => [
                'label' => 'Blue',
                'swatch' => '#2563eb',
                'light' => self::buildPalette('#2563eb', '#ffffff', '#ffffff', '#0f172a', '#f1f5f9', '#e2e8f0'),
                'dark' => self::buildPalette('#3b82f6', '#ffffff', '#09090b', '#fafafa', '#172033', '#243047', true),
            ],
            'emerald' => [
                'label' => 'Emerald',
                'swatch' => '#059669',
                'light' => self::buildPalette('#059669', '#ffffff', '#ffffff', '#062c22', '#ecfdf5', '#d1fae5'),
                'dark' => self::buildPalette('#10b981', '#022c22', '#071411', '#ecfdf5', '#0f241f', '#1c3b33', true),
            ],
            'orange' => [
                'label' => 'Orange',
                'swatch' => '#ea580c',
                'light' => self::buildPalette('#ea580c', '#ffffff', '#ffffff', '#0f172a', '#fff7ed', '#fed7aa'),
                'dark' => self::buildPalette('#f97316', '#ffffff', '#0c0a09', '#fafaf9', '#1c1917', '#292524', true),
            ],
            'rose' => [
                'label' => 'Rose',
                'swatch' => '#e11d48',
                'light' => self::buildPalette('#e11d48', '#ffffff', '#ffffff', '#0f172a', '#fff1f2', '#ffe4e6'),
                'dark' => self::buildPalette('#f43f5e', '#ffffff', '#0c0a09', '#fafaf9', '#1f1315', '#3b1d24', true),
            ],
            'violet' => [
                'label' => 'Violet',
                'swatch' => '#7c3aed',
                'light' => self::buildPalette('#7c3aed', '#ffffff', '#ffffff', '#0f172a', '#f5f3ff', '#e4e0fb'),
                'dark' => self::buildPalette('#8b5cf6', '#ffffff', '#09090b', '#fafafa', '#171426', '#2b2447', true),
            ],
        ];
    }

    /**
     * Build a consistent shadcn token palette from core colors.
     *
     * @return array<string, string>
     */
    private static function buildPalette(
        string $primary,
        string $primaryForeground,
        string $background,
        string $foreground,
        string $subtle,
        string $border,
        bool $isDark = false,
    ): array {
        return [
            '--background' => $background,
            '--foreground' => $foreground,
            '--card' => $isDark ? $subtle : '#ffffff',
            '--card-foreground' => $foreground,
            '--popover' => $isDark ? $subtle : '#ffffff',
            '--popover-foreground' => $foreground,
            '--primary' => $primary,
            '--primary-foreground' => $primaryForeground,
            '--secondary' => $subtle,
            '--secondary-foreground' => $foreground,
            '--muted' => $subtle,
            '--muted-foreground' => $isDark ? '#a1a1aa' : '#64748b',
            '--accent' => $subtle,
            '--accent-foreground' => $foreground,
            '--destructive' => $isDark ? '#ef4444' : '#dc2626',
            '--destructive-foreground' => '#ffffff',
            '--border' => $border,
            '--input' => $border,
            '--ring' => $primary,
            '--sidebar' => $isDark ? '#0f0f12' : '#fafafa',
            '--sidebar-foreground' => $foreground,
            '--sidebar-primary' => $primary,
            '--sidebar-primary-foreground' => $primaryForeground,
            '--sidebar-accent' => $subtle,
            '--sidebar-accent-foreground' => $foreground,
            '--sidebar-border' => $border,
            '--sidebar-ring' => $primary,
        ];
    }

    /**
     * Return default theme configuration for the given scope.
     *
     * @return array{preset: string, radius: string, mode: string, light: array<string, string>, dark: array<string, string>}
     */
    public static function defaultFor(string $scope): array
    {
        $presetKey = $scope === 'website' ? 'taxi-amber' : 'zinc';
        $preset = self::presets()[$presetKey];

        return [
            'preset' => $presetKey,
            'radius' => '0.625rem',
            'mode' => 'light',
            'light' => self::filterTokens($scope, $preset['light']),
            'dark' => self::filterTokens($scope, $preset['dark']),
        ];
    }

    /**
     * Load the stored theme configuration for a scope, falling back safely if DB is unavailable.
     *
     * @return array{preset: string, radius: string, mode: string, light: array<string, string>, dark: array<string, string>}
     */
    public static function get(string $scope): array
    {
        $default = self::defaultFor($scope);
        $key = self::settingKey($scope);

        try {
            $stored = Setting::getValue($key);
        } catch (Throwable) {
            return $default;
        }

        if (! is_array($stored)) {
            return $default;
        }

        return self::normalize($scope, array_replace_recursive($default, $stored));
    }

    /**
     * Persist validated theme configuration for a scope.
     *
     * @param  array<string, mixed>  $payload
     * @return array{preset: string, radius: string, mode: string, light: array<string, string>, dark: array<string, string>}
     */
    public static function save(string $scope, array $payload): array
    {
        $normalized = self::normalize($scope, array_replace_recursive(self::defaultFor($scope), $payload));
        Setting::putValue(self::settingKey($scope), $normalized);

        return $normalized;
    }

    /**
     * Render safe inline CSS variables for Blade `<style>` injection.
     */
    public static function toCss(string $scope): string
    {
        $theme = self::get($scope);

        $lightLines = ["--radius: {$theme['radius']};"];
        foreach ($theme['light'] as $token => $value) {
            $lightLines[] = "{$token}: {$value};";
        }

        $darkLines = [];
        foreach ($theme['dark'] as $token => $value) {
            $darkLines[] = "{$token}: {$value};";
        }

        $lightBlock = implode("\n    ", $lightLines);
        $darkBlock = implode("\n    ", $darkLines);

        return ":root {\n    {$lightBlock}\n}\n\n.dark {\n    {$darkBlock}\n}";
    }

    /**
     * Resolve setting key name for a theme scope.
     */
    public static function settingKey(string $scope): string
    {
        return $scope === 'website' ? self::WEBSITE_SETTING_KEY : self::ADMIN_SETTING_KEY;
    }

    /**
     * Keep only valid CSS tokens and sanitize all color/radius values.
     *
     * @param  array<string, mixed>  $data
     * @return array{preset: string, radius: string, mode: string, light: array<string, string>, dark: array<string, string>}
     */
    public static function normalize(string $scope, array $data): array
    {
        $default = self::defaultFor($scope);
        $presets = self::presets();

        $preset = is_string($data['preset'] ?? null) && (isset($presets[$data['preset']]) || $data['preset'] === 'custom')
            ? $data['preset']
            : $default['preset'];

        $radius = is_string($data['radius'] ?? null) && self::isSafeRadius($data['radius'])
            ? $data['radius']
            : $default['radius'];

        $mode = in_array($data['mode'] ?? null, ['light', 'dark', 'system'], true)
            ? $data['mode']
            : $default['mode'];

        $light = self::sanitizeTokens($scope, $data['light'] ?? [], $default['light']);
        $dark = self::sanitizeTokens($scope, $data['dark'] ?? [], $default['dark']);

        return [
            'preset' => $preset,
            'radius' => $radius,
            'mode' => $mode,
            'light' => $light,
            'dark' => $dark,
        ];
    }

    /**
     * Filter token array to the allowed set for the scope.
     *
     * @param  array<string, string>  $tokens
     * @return array<string, string>
     */
    private static function filterTokens(string $scope, array $tokens): array
    {
        $allowed = $scope === 'admin'
            ? array_merge(self::BASE_TOKENS, self::SIDEBAR_TOKENS)
            : self::BASE_TOKENS;

        $filtered = [];
        foreach ($allowed as $token) {
            if (isset($tokens[$token])) {
                $filtered[$token] = $tokens[$token];
            }
        }

        return $filtered;
    }

    /**
     * Sanitize an input token map against allowed keys and safe CSS color formats.
     *
     * @param  mixed  $input
     * @param  array<string, string>  $fallback
     * @return array<string, string>
     */
    private static function sanitizeTokens(string $scope, mixed $input, array $fallback): array
    {
        $input = is_array($input) ? $input : [];
        $result = $fallback;

        foreach (array_keys(self::filterTokens($scope, $fallback)) as $token) {
            $value = $input[$token] ?? null;
            if (is_string($value) && self::isSafeColor($value)) {
                $result[$token] = trim($value);
            }
        }

        return $result;
    }

    /**
     * Check whether a string is a safe CSS color value.
     */
    public static function isSafeColor(string $value): bool
    {
        $trimmed = trim($value);

        return (bool) preg_match(
            '/^(#[0-9a-fA-F]{3,8}|(rgb|rgba|hsl|hsla|oklch)\([0-9.\s,%\/deg]+\))$/',
            $trimmed,
        );
    }

    /**
     * Check whether a string is a safe CSS radius value.
     */
    public static function isSafeRadius(string $value): bool
    {
        return (bool) preg_match('/^(0|[0-9]+(\.[0-9]+)?)(rem|px)$/', trim($value));
    }
}
