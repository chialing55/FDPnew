<?php

namespace App\Support;

use App\Models\User;

final class ProjectFeatureAccess
{
    public const SCOPE = 'scope';

    public const ADMIN = 'admin';

    public const DISABLED = 'disabled';

    public static function mode(string $site, string $module, string $feature): string
    {
        $mode = config("data-management.features.{$site}.{$module}.{$feature}", self::DISABLED);

        return in_array($mode, [self::SCOPE, self::ADMIN, self::DISABLED], true)
            ? $mode
            : self::DISABLED;
    }

    public static function allows(?User $user, string $site, string $module, string $feature): bool
    {
        if (! $user || ! $user->canScope($site, $module)) {
            return false;
        }

        return match (self::mode($site, $module, $feature)) {
            self::SCOPE => true,
            self::ADMIN => (bool) $user->is_admin,
            default => false,
        };
    }

    /**
     * Navigation is rendered only after the enclosing project scope middleware
     * succeeds, so it only needs to apply the feature-specific part here.
     */
    public static function visibleTo(?User $user, string $site, string $module, string $feature): bool
    {
        return match (self::mode($site, $module, $feature)) {
            self::SCOPE => $user !== null,
            self::ADMIN => (bool) ($user?->is_admin ?? false),
            default => false,
        };
    }
}
