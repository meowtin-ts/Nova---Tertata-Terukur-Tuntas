<?php

namespace App\Support;

/**
 * Single source of truth for "which sidebar section owns the current page".
 *
 * The sidebar has one permanent DOM (Turbo `data-turbo-permanent`), so both the
 * Blade render and the client-side sync must agree on the active menu entry.
 * Viewing another user's profile lives under User Management even though the
 * URL is /profile/{id}, so the URL alone is not enough to decide.
 */
class SidebarState
{
    /**
     * URL whose path decides the active menu entry.
     */
    public static function activeUrl(?string $routeName = null, mixed $routeParams = null): string
    {
        $routeName ??= request()->route()?->getName();

        if ($routeName === 'profile.show') {
            $id = is_array($routeParams)
                ? ($routeParams['id'] ?? null)
                : $routeParams;

            $id ??= request()->route('id');

            // Someone else's profile is reached from User Management; your own
            // profile (even with an explicit id) stays under Pengaturan & Profil.
            if ($id !== null && (int) $id !== (int) auth()->id()) {
                return route('user-management');
            }

            return route('profile.index');
        }

        return url()->current();
    }

    /**
     * Is the given menu route/path currently active?
     */
    public static function is(string $candidateUrl, ?string $routeName = null): bool
    {
        $current = rtrim(strtok(self::activeUrl(), '?'), '/') ?: '/';
        $candidate = rtrim(strtok($candidateUrl, '?'), '/') ?: '/';

        return $candidate === '/' ? $current === '/' : $current === $candidate;
    }
}
