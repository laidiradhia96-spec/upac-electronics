<?php

namespace App\Support;

final class CompareSelection
{
    public const MAX_PRODUCTS = 4;

    public static function normalize(array $slugs): array
    {
        $normalized = [];

        foreach ($slugs as $slug) {
            if (! is_string($slug)) {
                continue;
            }

            $slug = trim($slug);

            if ($slug === ''
                || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1
                || in_array($slug, $normalized, true)) {
                continue;
            }

            $normalized[] = $slug;

            if (count($normalized) === self::MAX_PRODUCTS) {
                break;
            }
        }

        return $normalized;
    }
}
