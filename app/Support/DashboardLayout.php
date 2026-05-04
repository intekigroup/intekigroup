<?php

namespace App\Support;

use App\Models\Setting;

class DashboardLayout
{
    /** Catalogue of toggleable widgets, in display order. */
    public const WIDGETS = [
        'kpis'              => 'KPI strip',
        'brand_performance' => 'Brand performance / single brand chart',
        'approvals_list'    => 'Quick onboarding hints',
        'digest'            => 'Last-month P&L + top clients + AR',
        'recent_invoices'   => 'Recent invoices',
        'activity'          => 'Today’s activity feed',
    ];

    public static function hiddenFor(int $userId): array
    {
        $raw = Setting::get('dashboard', 'user:' . $userId . ':hidden', []);
        return is_array($raw) ? array_values(array_intersect($raw, array_keys(self::WIDGETS))) : [];
    }

    public static function isVisible(int $userId, string $widget): bool
    {
        return ! in_array($widget, self::hiddenFor($userId), true);
    }

    public static function setHidden(int $userId, array $hidden): void
    {
        $hidden = array_values(array_unique(array_intersect($hidden, array_keys(self::WIDGETS))));
        Setting::put('dashboard', 'user:' . $userId . ':hidden', $hidden);
    }
}
