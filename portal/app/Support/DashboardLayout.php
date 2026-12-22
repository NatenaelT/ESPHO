<?php

namespace App\Support;

use App\Models\User;

/** Order and visibility of dashboard tiles, chosen by each person and saved on their account. */
class DashboardLayout
{
    /** @param array<string, string> $widgets key => title (only the ones this person may see) */
    public static function resolve(User $user, string $scope, array $widgets): array
    {
        $prefs = ($user->dashboard_prefs ?? [])[$scope] ?? [];
        $order = array_values(array_filter($prefs['order'] ?? [], fn ($k) => isset($widgets[$k])));
        foreach (array_keys($widgets) as $k) {
            if (! in_array($k, $order, true)) {
                $order[] = $k;
            }
        }
        $hidden = array_values(array_intersect($prefs['hidden'] ?? [], array_keys($widgets)));

        return ['order' => $order, 'hidden' => $hidden, 'titles' => $widgets, 'scope' => $scope];
    }

    public static function save(User $user, string $scope, array $order, array $hidden): void
    {
        $prefs = $user->dashboard_prefs ?? [];
        $prefs[$scope] = ['order' => array_values(array_unique(array_map('strval', $order))), 'hidden' => array_values(array_unique(array_map('strval', $hidden)))];
        $user->forceFill(['dashboard_prefs' => $prefs])->save();
    }
}
