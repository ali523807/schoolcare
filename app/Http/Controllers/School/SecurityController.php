<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Support\RolePermissions;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SecurityController extends Controller
{
    public function __invoke(Request $request, TenantContext $context): View
    {
        abort_unless(RolePermissions::allows($request->user()->role, 'settings.manage'), 403);
        $lastSchedulerRun = Cache::get('ops.scheduler.last_seen');

        return view('school.security.index', [
            'school' => $context->tenant(),
            'queuedJobs' => DB::table('jobs')->count(),
            'failedJobs' => DB::table('failed_jobs')->count(),
            'lastSchedulerRun' => $lastSchedulerRun,
            'schedulerHealthy' => $lastSchedulerRun && now()->diffInMinutes($lastSchedulerRun) <= 10,
            'mfaEnabled' => $request->user()->mfa_confirmed_at !== null,
        ]);
    }
}
