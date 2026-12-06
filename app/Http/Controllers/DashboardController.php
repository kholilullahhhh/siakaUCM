<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(protected DashboardService $dashboardService) {}

    /**
     * Display the dashboard analytics page
     */
    public function index(Request $request)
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
            return view('pages.dashboard.admin', [
                'siakaSummary' => $siakaSummary,
                'dashboard' => $this->dashboardService->dashboardData($user, $request->only([
                    'academic_year_id',
                    'semester_id',
                    'faculty_id',
                    'study_program_id',
                ])),
            ]);
        }

        // Default dashboard for non-admin users
        return view('pages.dashboard.user', compact('siakaSummary'));
    }
}
