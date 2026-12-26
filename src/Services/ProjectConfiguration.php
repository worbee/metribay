<?php

namespace Metribay\Core\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Metribay\Core\Models\Project;

final class ProjectConfiguration
{
    /** A free slug in the current workspace. */
    public static function slug(string $name): string
    {
        $slug = substr(Str::slug($name) ?: 'project', 0, 85);
        $candidate = $slug;
        $i = 2;
        while (Project::query()->where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$i++;
        }

        return $candidate;
    }

    public static function domain(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $domain = rtrim(preg_replace('~^https?://~i', '', $value), '/');
        if (! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || str_contains($domain, '/')) {
            throw ValidationException::withMessages(['domain' => __('Use a hostname such as example.com.')]);
        }

        return mb_strtolower($domain);
    }
}
