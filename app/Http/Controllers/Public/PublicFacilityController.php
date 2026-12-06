<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Repositories\CampusFacilityRepository;
use App\Services\LandingPublicService;

class PublicFacilityController extends Controller
{
    public function __construct(
        protected CampusFacilityRepository $facilityRepository,
        protected LandingPublicService $landingPublicService
    ) {}

    public function index()
    {
        return view('pages.public.facilities-index', [
            'facilities' => $this->facilityRepository->published(),
            'navigation' => $this->landingPublicService->navigation('header'),
        ]);
    }
}
