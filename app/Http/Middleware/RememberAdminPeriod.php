<?php

namespace App\Http\Middleware;

use App\Models\InvitationCategory;
use App\Models\InvitationRecipient;
use App\Models\YudisiumPeriod;
use App\Support\AdminContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menjaga satu "event yang sedang dikelola" di seluruh halaman admin.
 *
 * - GET dengan ?period_id=… → event itu diingat di session.
 * - GET tanpa period_id     → period_id dari session disisipkan ke request,
 *   sehingga controller lama otomatis memakai event yang sama.
 * - Halaman edit event/kategori → event pemiliknya ikut diingat.
 */
class RememberAdminPeriod
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET')) {
            return $next($request);
        }

        $routePeriod = $request->route('period');
        $routeCategory = $request->route('category');
        $routeRecipient = $request->route('recipient');

        if ($routePeriod instanceof YudisiumPeriod) {
            AdminContext::remember($routePeriod->id);
        } elseif ($routeCategory instanceof InvitationCategory) {
            AdminContext::remember($routeCategory->period_id);
        } elseif ($routeRecipient instanceof InvitationRecipient && ! $request->query->has('period_id')) {
            AdminContext::remember($routeRecipient->period_id);
        }

        if ($request->query->has('period_id')) {
            AdminContext::remember($request->integer('period_id'));
        } elseif ($periodId = AdminContext::currentPeriodId()) {
            $request->query->set('period_id', $periodId);
            $request->merge(['period_id' => $periodId]);
        }

        return $next($request);
    }
}
