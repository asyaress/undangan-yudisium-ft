<?php

namespace App\Support;

use App\Models\YudisiumPeriod;

/**
 * Event yang sedang dikelola admin (disimpan di session).
 *
 * Hanya mengatur tampilan/navigasi: controller tetap membaca `period_id`
 * dari request seperti sebelumnya, middleware RememberAdminPeriod yang
 * mengisinya dari session bila tidak ada di URL.
 */
class AdminContext
{
    public const SESSION_KEY = 'admin.current_period_id';

    public static function currentPeriodId(): ?int
    {
        $periods = AdminDashboardCache::periods();
        $stored = (int) session(self::SESSION_KEY);

        if ($stored && $periods->contains('id', $stored)) {
            return $stored;
        }

        return AdminDashboardCache::activePeriod()?->id ?: $periods->first()?->id;
    }

    public static function currentPeriod(): ?YudisiumPeriod
    {
        $id = self::currentPeriodId();

        return $id ? AdminDashboardCache::periods()->firstWhere('id', $id) : null;
    }

    public static function remember(?int $periodId): void
    {
        if (! $periodId) {
            return;
        }

        if (AdminDashboardCache::periods()->contains('id', $periodId)) {
            session([self::SESSION_KEY => $periodId]);
        }
    }
}
