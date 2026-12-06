<?php

namespace App\Http\Controllers;

use App\Services\OrganizationChartService;
use App\Services\OrganizationPeriodService;
use App\Services\OrganizationPositionService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrganizationChartController extends Controller
{
    public function __construct(
        protected OrganizationChartService $chartService,
        protected OrganizationPeriodService $periodService,
        protected OrganizationPositionService $positionService
    ) {}

    public function index(Request $request)
    {
        $periods = $this->periodService->all();
        $selected = null;

        if ($request->filled('period_id')) {
            $selected = $periods->firstWhere('id', (int) $request->input('period_id'));
        }

        $selected ??= $this->chartService->activePublishedPeriod() ?? $periods->first();

        return view('pages.operations.organization-chart', [
            'title' => 'Struktur Organisasi',
            'periods' => $periods,
            'period' => $selected,
            'tree' => $selected ? $this->chartService->treeForPeriod($selected, false) : collect(),
            'canManage' => auth()->user()->hasPermission('organization-chart.index', 'update'),
        ]);
    }

    public function move(Request $request, int $id)
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:organization_positions,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $this->positionService->move($id, $validated['parent_id'] ?? null, $validated['sort_order'] ?? null);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Posisi jabatan berhasil dipindahkan.');
    }
}
