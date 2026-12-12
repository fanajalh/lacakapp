<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardCacheService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        if ($user->school_id !== null) {
            $user->loadMissing('school');
        }

        return view('admin.dashboard', $this->dashboardCache->getAdminDashboardData($user));
    }
}
