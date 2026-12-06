<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Services\LandingPublicService;

class PublicStudyProgramController extends Controller
{
    public function __construct(protected LandingPublicService $landingPublicService) {}

    public function index()
    {
        $programs = StudyProgram::publicActive()
            ->with(['faculty', 'academicLevel'])
            ->orderBy('name')
            ->get()
            ->groupBy('faculty_id');

        $faculties = Faculty::publicActive()->orderBy('name')->get();

        return view('pages.public.programs-index', [
            'programsByFaculty' => $programs,
            'faculties' => $faculties,
            'navigation' => $this->landingPublicService->navigation('header'),
        ]);
    }

    public function show(string $slug)
    {
        $program = StudyProgram::publicActive()
            ->with(['faculty', 'academicLevel'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('pages.public.program-show', [
            'program' => $program,
            'navigation' => $this->landingPublicService->navigation('header'),
        ]);
    }
}
