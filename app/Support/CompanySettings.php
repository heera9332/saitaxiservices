<?php

namespace App\Support;

use App\Models\Setting;
use Throwable;

class CompanySettings
{
    public const SETTING_KEY = 'company';

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return config('company', []);
    }

    /**
     * Return merged company settings from DB (or config/company.php defaults).
     *
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        $defaults = self::defaults();

        try {
            $stored = Setting::getValue(self::SETTING_KEY);
        } catch (Throwable) {
            return self::normalize($defaults, $defaults);
        }

        if (! is_array($stored)) {
            return self::normalize($defaults, $defaults);
        }

        return self::normalize($stored, $defaults);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function save(array $input): array
    {
        $normalized = self::normalize($input, self::defaults());
        Setting::putValue(self::SETTING_KEY, $normalized);

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $defaults
     * @return array<string, mixed>
     */
    private static function normalize(array $data, array $defaults): array
    {
        $phone = trim((string) ($data['phone'] ?? $defaults['phone'] ?? ''));
        $phoneHref = trim((string) ($data['phone_href'] ?? ''));
        if ($phoneHref === '') {
            $phoneHref = preg_replace('/[^+\d]/', '', $phone) ?: '';
        }

        $socialInput = is_array($data['social'] ?? null) ? $data['social'] : [];
        $defaultSocial = is_array($defaults['social'] ?? null) ? $defaults['social'] : [];

        return [
            'name' => trim((string) ($data['name'] ?? $defaults['name'] ?? config('app.name', 'Sai Taxi Service'))),
            'tagline' => trim((string) ($data['tagline'] ?? $defaults['tagline'] ?? '')),
            'phone' => $phone,
            'phone_href' => $phoneHref,
            'whatsapp' => preg_replace('/\D+/', '', (string) ($data['whatsapp'] ?? $defaults['whatsapp'] ?? '')) ?: '',
            'email' => trim((string) ($data['email'] ?? $defaults['email'] ?? '')),
            'address' => trim((string) ($data['address'] ?? $defaults['address'] ?? '')),
            'city' => trim((string) ($data['city'] ?? $defaults['city'] ?? '')),
            'region' => trim((string) ($data['region'] ?? $defaults['region'] ?? '')),
            'country' => strtoupper(trim((string) ($data['country'] ?? $defaults['country'] ?? 'IN'))) ?: 'IN',
            'social' => [
                'facebook' => trim((string) ($socialInput['facebook'] ?? $defaultSocial['facebook'] ?? '')),
                'instagram' => trim((string) ($socialInput['instagram'] ?? $defaultSocial['instagram'] ?? '')),
                'twitter' => trim((string) ($socialInput['twitter'] ?? $defaultSocial['twitter'] ?? '')),
            ],
            'locations' => array_values(array_filter(array_map(
                static fn (mixed $item): string => trim((string) $item),
                is_array($data['locations'] ?? null) ? $data['locations'] : ($defaults['locations'] ?? []),
            ), static fn (string $item): bool => $item !== '')),
            'services' => array_values(array_map(
                static fn (mixed $item): array => [
                    'icon' => trim((string) ($item['icon'] ?? 'map-pin')) ?: 'map-pin',
                    'title' => trim((string) ($item['title'] ?? '')),
                    'description' => trim((string) ($item['description'] ?? '')),
                    'trip_type' => in_array($item['trip_type'] ?? null, ['local', 'one_way', 'round_trip'], true)
                        ? $item['trip_type']
                        : 'round_trip',
                ],
                array_filter(
                    is_array($data['services'] ?? null) ? $data['services'] : ($defaults['services'] ?? []),
                    static fn (mixed $item): bool => is_array($item) && trim((string) ($item['title'] ?? '')) !== '',
                ),
            )),
            'routes' => array_values(array_map(
                static fn (mixed $item): array => [
                    'from' => trim((string) ($item['from'] ?? '')),
                    'to' => trim((string) ($item['to'] ?? '')),
                    'distance' => trim((string) ($item['distance'] ?? '')),
                    'duration' => trim((string) ($item['duration'] ?? '')),
                    'trip_type' => in_array($item['trip_type'] ?? null, ['local', 'one_way', 'round_trip'], true)
                        ? $item['trip_type']
                        : 'one_way',
                ],
                array_filter(
                    is_array($data['routes'] ?? null) ? $data['routes'] : ($defaults['routes'] ?? []),
                    static fn (mixed $item): bool => is_array($item)
                        && trim((string) ($item['from'] ?? '')) !== ''
                        && trim((string) ($item['to'] ?? '')) !== '',
                ),
            )),
            'benefits' => array_values(array_map(
                static fn (mixed $item): array => [
                    'icon' => trim((string) ($item['icon'] ?? 'shield-check')) ?: 'shield-check',
                    'title' => trim((string) ($item['title'] ?? '')),
                    'description' => trim((string) ($item['description'] ?? '')),
                ],
                array_filter(
                    is_array($data['benefits'] ?? null) ? $data['benefits'] : ($defaults['benefits'] ?? []),
                    static fn (mixed $item): bool => is_array($item) && trim((string) ($item['title'] ?? '')) !== '',
                ),
            )),
            'faqs' => array_values(array_map(
                static fn (mixed $item): array => [
                    'question' => trim((string) ($item['question'] ?? '')),
                    'answer' => trim((string) ($item['answer'] ?? '')),
                ],
                array_filter(
                    is_array($data['faqs'] ?? null) ? $data['faqs'] : ($defaults['faqs'] ?? []),
                    static fn (mixed $item): bool => is_array($item)
                        && trim((string) ($item['question'] ?? '')) !== ''
                        && trim((string) ($item['answer'] ?? '')) !== '',
                ),
            )),
        ];
    }
}
