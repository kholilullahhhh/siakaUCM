<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;

class DashboardController extends Controller
{
    public function __construct(protected DashboardService $dashboardService) {}

    /**
     * Display the dashboard analytics page
     */
    public function index()
    {
        $user = auth()->user();
        $siakaSummary = $this->dashboardService->summary($user);

        // Check if user is Admin or Super Admin
        if ($user->role && in_array($user->role->slug, [
            'super-admin',
            'admin',
            'admin-akademik',
            'pimpinan',
            'admin-fakultas',
            'admin-prodi',
            'admin-keuangan',
        ], true)) {
            return view('pages.dashboard.admin', compact('siakaSummary'));
        }

        // Default dashboard for non-admin users
        return view('pages.dashboard.user', compact('siakaSummary'));
    }
}
