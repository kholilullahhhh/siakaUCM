<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Services\LandingPublicService;

class PublicFacultyController extends Controller
{
    public function __construct(protected LandingPublicService $landingPublicService) {}

    public function index()
    {
        $faculties = Faculty::publicActive()
            ->with(['studyPrograms' => fn ($q) => $q->publicActive()->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('pages.public.faculties-index', [
            'faculties' => $faculties,
            'navigation' => $this->landingPublicService->navigation('header'),
        ]);
    }

    public function show(string $slug)
    {
        $faculty = Faculty::publicActive()
            ->with(['studyPrograms' => fn ($q) => $q->publicActive()->orderBy('name')])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('pages.public.faculty-show', [
            'faculty' => $faculty,
            'navigation' => $this->landingPublicService->navigation('header'),
        ]);
    }
}
