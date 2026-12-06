<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\LandingPublicService;
use App\Services\OrganizationChartService;

class PublicOrganizationChartController extends Controller
{
    public function __construct(
        protected OrganizationChartService $chartService,
        protected LandingPublicService $landingPublicService
    ) {}

    public function index()
    {
        $period = $this->chartService->activePublishedPeriod();

        return view('pages.public.organization-chart', [
            'period' => $period,
            'tree' => $period ? $this->chartService->treeForPeriod($period, true) : collect(),
            'navigation' => $this->landingPublicService->navigation('header'),
            'adminMode' => false,
        ]);
    }
}
