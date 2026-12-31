<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\Role;
use App\Models\State;
use App\Models\User;
use App\Services\Astro\DailyAstroSummaryService;
use App\Services\Astro\PanchakService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private DailyAstroSummaryService $dailySummary,
        private PanchakService $panchak,
    ) {}

    public function __invoke(): View
    {
        $timezone = (string) config('kp.timezone');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $todayDate = $today->toDateString();
        $soonDate = $today->addDays(7)->toDateString();

        $userBase = User::query()->where('role_id', Role::USER);
        $userCount = (clone $userBase)->count();
        $activeUserCount = (clone $userBase)->where('status', User::STATUS_ACTIVE)->count();
        $expiredUserCount = (clone $userBase)->whereNotNull('valid_until')->where('valid_until', '<', $todayDate)->count();
        $expiringSoonCount = (clone $userBase)
            ->where('status', User::STATUS_ACTIVE)
            ->whereBetween('valid_until', [$todayDate, $soonDate])
            ->count();

        $recentUsers = (clone $userBase)
            ->whereNotNull('last_login')
            ->orderByDesc('last_login')
            ->limit(5)
            ->get();

        $expiringUsers = (clone $userBase)
            ->whereNotNull('valid_until')
            ->orderBy('valid_until')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'userCount' => $userCount,
            'activeUserCount' => $activeUserCount,
            'inactiveUserCount' => $userCount - $activeUserCount,
            'expiredUserCount' => $expiredUserCount,
            'expiringSoonCount' => $expiringSoonCount,
            'activeCountries' => Country::query()->active()->count(),
            'activeStates' => State::query()->active()->count(),
            'activeCities' => City::query()->active()->count(),
            'totalCities' => City::query()->count(),
            'recentUsers' => $recentUsers,
            'expiringUsers' => $expiringUsers,
            'todayDate' => $todayDate,
            'todayAstro' => $this->dailySummary->analyzeDay($todayDate, $timezone),
            'todayPanchak' => $this->panchak->today($todayDate, '09:15', $timezone),
        ]);
    }
}
