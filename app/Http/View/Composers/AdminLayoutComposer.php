<?php

namespace App\Http\View\Composers;

use App\Support\AdminContext;
use App\Support\AdminDashboardCache;
use Illuminate\View\View;

class AdminLayoutComposer
{
    public function compose(View $view): void
    {
        $activePeriod = AdminDashboardCache::activePeriod();
        $currentPeriod = AdminContext::currentPeriod();
        $privateCategories = AdminDashboardCache::privateCategories();

        $view->with([
            'activePeriod' => $activePeriod,
            'currentPeriod' => $currentPeriod,
            'adminPeriods' => AdminDashboardCache::periods(),
            'privateCategories' => $privateCategories,
            'currentGuestCategories' => $currentPeriod
                ? $privateCategories->where('period_id', $currentPeriod->id)->values()
                : collect(),
            'sidebarStats' => AdminDashboardCache::sidebarStats($currentPeriod?->id),
        ]);
    }
}
