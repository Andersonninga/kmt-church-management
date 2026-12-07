<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\OrganizationalDepartment;
use App\Models\OrganizationalLeader;
use App\Models\OrganizationalProject;
use App\Services\OrganizationOverview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Sends each user to the dashboard of their own organizational level. */
    public function home(Request $request): RedirectResponse
    {
        $user = $request->user();

        return match (true) {
            $user->role === UserRole::DioceseAdmin && $user->diocese_id !== null => redirect()->route('dioceses.show', $user->diocese_id),
            $user->role === UserRole::JimboAdmin && $user->jimbo_id !== null => redirect()->route('majimbo.show', $user->jimbo_id),
            $user->role === UserRole::TawiAdmin && $user->tawi_id !== null => redirect()->route('tawis.show', $user->tawi_id),
            default => redirect()->route('organization.dashboard'),
        };
    }

    /**
     * National Organizational Management Dashboard. For lower-level
     * administrators the same page is shown, scoped to their own branch.
     */
    public function organization(Request $request, OrganizationOverview $overview): View
    {
        $user = $request->user();

        return view('organization.dashboard', [
            'stats' => $overview->statistics($user),
            'recent' => $overview->recentlyRegistered($user),
            'breakdown' => $user->isNational() ? $overview->dioceseBreakdown($user) : collect(),
            'tree' => $overview->tree($user),
            'nationalLeaders' => OrganizationalLeader::query()
                ->where('level', OrganizationalLeader::LEVEL_NATIONAL)
                ->where('is_active', true)
                ->orderBy('full_name')
                ->limit(8)
                ->get(),
            'nationalDepartments' => OrganizationalDepartment::query()
                ->where('level', OrganizationalDepartment::LEVEL_NATIONAL)
                ->where('is_active', true)
                ->orderBy('name')
                ->limit(8)
                ->get(),
            'allProjectsCount' => OrganizationalProject::query()->visibleTo($user)->count(),
        ]);
    }
}
