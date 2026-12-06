<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use App\Models\Faculty;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\AnnouncementService;
use Illuminate\Validation\ValidationException;

class AnnouncementController extends AcademicMasterController
{
    public function __construct(
        protected AnnouncementService $announcementService
    ) {
        parent::__construct($announcementService);
    }

    public function index()
    {
        $user = auth()->user();
        $readIds = $user->announcementReads()->pluck('announcement_id')->all();

        return view('pages.operations.announcements-index', [
            'title' => $this->pageTitle(),
            'description' => $this->pageDescription(),
            'visible' => $this->announcementService->visibleFor($user),
            'manageable' => $this->canManage() ? $this->announcementService->all() : collect(),
            'readIds' => $readIds,
            'canManage' => $this->canManage(),
        ]);
    }

    protected function indexData()
    {
        return $this->announcementService->all();
    }

    protected function routeName(): string
    {
        return 'announcements';
    }

    protected function pageTitle(): string
    {
        return 'Pengumuman';
    }

    protected function pageDescription(): string
    {
        return 'Kelola pengumuman bertarget audience dan jadwal tayangnya.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Judul', 'field' => 'title'],
            ['label' => 'Audiens', 'field' => 'audience_scope', 'type' => 'badge', 'labels' => Announcement::SCOPES],
            ['label' => 'Mulai', 'field' => 'publish_start', 'type' => 'date'],
            ['label' => 'Selesai', 'field' => 'publish_end', 'type' => 'date'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Judul', 'type' => 'text', 'col' => 12, 'required' => true],
            ['name' => 'audience_scope', 'label' => 'Audiens', 'type' => 'select', 'col' => 6, 'required' => true, 'options' => Announcement::SCOPES, 'placeholder' => 'Pilih audiens'],
            ['name' => 'target_ids', 'label' => 'Target ID', 'type' => 'text', 'col' => 6, 'placeholder' => 'Dipilih pada form khusus'],
            ['name' => 'publish_start', 'label' => 'Mulai Tayang', 'type' => 'datetime-local', 'col' => 6],
            ['name' => 'publish_end', 'label' => 'Akhir Tayang', 'type' => 'datetime-local', 'col' => 6],
            ['name' => 'content', 'label' => 'Isi', 'type' => 'textarea', 'col' => 12, 'rows' => 6, 'required' => true],
            ['name' => 'is_active', 'label' => 'Pengumuman aktif', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function create()
    {
        return $this->announcementForm(null);
    }

    public function edit(int $id)
    {
        $announcement = $this->announcementService->find($id);
        $this->ensureCanManage();

        return $this->announcementForm($announcement);
    }

    public function show(int $id)
    {
        $announcement = $this->announcementService->find($id);
        $announcement->load(['targets', 'createdBy']);

        if (! $this->canManage() && ! $announcement->isCurrentlyVisible()) {
            abort(404);
        }

        if (! $this->canManage() && ! $this->announcementVisibleTo($announcement)) {
            abort(403, 'Anda tidak memiliki akses ke pengumuman ini.');
        }

        $this->announcementService->markRead($announcement, auth()->user());

        return view('pages.operations.announcement-show', [
            'title' => 'Pengumuman',
            'announcement' => $announcement,
        ]);
    }

    public function store(AnnouncementRequest $request)
    {
        $this->ensureCanManage();

        try {
            $this->announcementService->create(
                $this->announcementData($request),
                $this->targetIds($request),
                auth()->id()
            );
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('announcements.index')
            ->with('success', 'Pengumuman berhasil diterbitkan.');
    }

    public function update(AnnouncementRequest $request, int $id)
    {
        $this->ensureCanManage();

        try {
            $this->announcementService->update($id, $this->announcementData($request), $this->targetIds($request));
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('announcements.index')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->ensureCanManage();

        return parent::destroy($id);
    }

    protected function announcementForm(?Announcement $announcement)
    {
        return view('pages.operations.announcement-form', [
            'title' => $this->pageTitle(),
            'announcement' => $announcement,
            'roles' => Role::orderBy('name')->get(),
            'faculties' => Faculty::orderBy('name')->get(),
            'studyPrograms' => StudyProgram::orderBy('name')->get(),
            'users' => User::with('role')->orderBy('name')->get(),
            'scopes' => Announcement::SCOPES,
        ]);
    }

    protected function announcementData(AnnouncementRequest $request): array
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        unset($data['target_ids'], $data['cohort_years']);

        return $data;
    }

    protected function targetIds(AnnouncementRequest $request): array
    {
        if ($request->input('audience_scope') === 'cohort') {
            $years = $request->input('cohort_years') ?? $request->input('target_ids') ?? [];
            $values = is_array($years) ? $years : explode(',', (string) $years);

            return collect($values)
                ->map(fn ($value) => trim((string) $value))
                ->filter()
                ->map(fn ($value) => (int) $value)
                ->values()
                ->all();
        }

        return collect($request->input('target_ids') ?? [])
            ->map(fn ($value) => (int) $value)
            ->values()
            ->all();
    }

    protected function announcementVisibleTo(Announcement $announcement): bool
    {
        return $this->announcementService->visibleFor(auth()->user())
            ->contains('id', $announcement->id);
    }

    protected function canManage(): bool
    {
        return in_array(auth()->user()->role?->slug, ['super-admin', 'admin', 'admin-akademik'], true);
    }

    protected function ensureCanManage(): void
    {
        if (! $this->canManage()) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola pengumuman.');
        }
    }
}
