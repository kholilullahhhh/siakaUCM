<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\AttendanceSessionRequest;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\ClassParticipant;
use App\Services\AcademicScopeService;
use App\Services\AttendanceService;
use App\Services\AttendanceSessionService;
use App\Services\ClassOfferingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceSessionController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected AttendanceSessionService $attendanceSessionService,
        protected AttendanceService $attendanceService,
        protected ClassOfferingService $classOfferingService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($attendanceSessionService);
    }

    public function index()
    {
        return view('pages.operations.attendance-sessions-index', [
            'title' => $this->pageTitle(),
            'description' => $this->pageDescription(),
            'data' => $this->attendanceSessionService->allForScope($this->scopeService->for(auth()->user())),
        ]);
    }

    protected function indexData()
    {
        return $this->attendanceSessionService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'attendance-sessions';
    }

    protected function pageTitle(): string
    {
        return 'Presensi';
    }

    protected function pageDescription(): string
    {
        return 'Kelola sesi pertemuan dan kehadiran mahasiswa per kelas.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Tanggal', 'field' => 'session_date', 'type' => 'date'],
            ['label' => 'Pertemuan', 'field' => 'meeting_no', 'type' => 'number'],
            ['label' => 'Mata Kuliah', 'field' => 'classOffering.course.name'],
            ['label' => 'Kelas', 'field' => 'classOffering.class_code', 'type' => 'code'],
            ['label' => 'Topik', 'field' => 'topic'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => AttendanceSession::STATUSES],
        ];
    }

    protected function fields(): array
    {
        $scope = $this->scopeService->for(auth()->user());
        $offerings = $this->classOfferingService->allForScope($scope);

        if ($scope->lecturerId !== null) {
            $offerings = $offerings->filter(
                fn ($offering) => $offering->teachingAssignments->contains(
                    fn ($assignment) => (int) $assignment->lecturer_id === (int) $scope->lecturerId && $assignment->is_active
                )
            );
        }

        return [
            [
                'name' => 'class_offering_id',
                'label' => 'Kelas',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $offerings->mapWithKeys(fn ($offering) => [
                    $offering->id => ($offering->semester?->name ?? '-').' — '.($offering->course?->code ?? '-').' '.$offering->class_code,
                ])->toArray(),
                'placeholder' => 'Pilih kelas yang diampu',
            ],
            ['name' => 'meeting_no', 'label' => 'Pertemuan Ke-', 'type' => 'number', 'col' => 3, 'required' => true, 'min' => 1],
            ['name' => 'session_date', 'label' => 'Tanggal Sesi', 'type' => 'date', 'col' => 3, 'required' => true],
            ['name' => 'start_time', 'label' => 'Waktu Mulai', 'type' => 'time', 'col' => 3],
            ['name' => 'end_time', 'label' => 'Waktu Selesai', 'type' => 'time', 'col' => 3],
            ['name' => 'topic', 'label' => 'Topik', 'type' => 'text', 'col' => 6, 'placeholder' => 'Topik pertemuan'],
        ];
    }

    public function store(AttendanceSessionRequest $request)
    {
        $data = $request->validated();
        $this->ensureOfferingAccessible($this->classOfferingService->find((int) $data['class_offering_id']));

        $this->attendanceSessionService->create($data);

        return $this->redirectAfterSave('Sesi presensi berhasil ditambahkan.');
    }

    public function update(AttendanceSessionRequest $request, int $id)
    {
        $session = $this->attendanceSessionService->find($id);
        $this->ensureOfferingAccessible($session->classOffering);

        $data = $request->validated();
        $this->ensureOfferingAccessible($this->classOfferingService->find((int) $data['class_offering_id']));

        $this->attendanceSessionService->update($id, $data);

        return $this->redirectAfterSave('Sesi presensi berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $session = $this->attendanceSessionService->find($id);
        $this->ensureOfferingAccessible($session->classOffering);

        return parent::destroy($id);
    }

    public function open(int $id)
    {
        $session = $this->attendanceSessionService->find($id);
        $this->ensureOfferingAccessible($session->classOffering);

        try {
            $this->attendanceSessionService->open($id, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Sesi presensi berhasil dibuka.');
    }

    public function close(int $id)
    {
        $session = $this->attendanceSessionService->find($id);
        $this->ensureOfferingAccessible($session->classOffering);

        try {
            $this->attendanceSessionService->close($id, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Sesi presensi berhasil ditutup.');
    }

    public function manage(int $id)
    {
        $session = $this->attendanceSessionService->find($id);
        $this->ensureOfferingAccessible($session->classOffering, allowStudentParticipant: true);

        $session->load(['classOffering.course', 'classOffering.semester', 'attendances.student']);

        $scope = $this->scopeService->for(auth()->user());
        $participants = ClassParticipant::query()
            ->where('class_offering_id', $session->class_offering_id)
            ->where('status', 'active')
            ->with('student')
            ->get()
            ->sortBy(fn ($participant) => $participant->student?->name)
            ->values();

        if ($scope->studentId !== null) {
            $participants = $participants->where('student_id', $scope->studentId)->values();
        }

        return view('pages.operations.attendance-session-manage', [
            'title' => 'Presensi',
            'session' => $session,
            'participants' => $participants,
            'attendanceStatuses' => Attendance::STATUSES,
            'canManage' => $this->canManageAttendance(),
            'canCorrect' => $this->canCorrectAttendance(),
        ]);
    }

    public function saveRecords(Request $request, int $id)
    {
        $session = $this->attendanceSessionService->find($id);
        $this->ensureOfferingAccessible($session->classOffering);
        $this->ensureCanManageAttendance();

        $data = $this->validateAttendancePayload($request);

        try {
            $saved = $this->attendanceService->saveForSession($id, $data, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "{$saved} catatan presensi berhasil disimpan.");
    }

    public function correctRecords(Request $request, int $id)
    {
        $session = $this->attendanceSessionService->find($id);
        $this->ensureOfferingAccessible($session->classOffering);
        $this->ensureCanCorrectAttendance();

        $request->validate([
            'correction_note' => ['required', 'string', 'max:1000'],
        ], [
            'correction_note.required' => 'Catatan koreksi wajib diisi.',
        ]);

        $data = $this->validateAttendancePayload($request);

        try {
            $saved = $this->attendanceService->correctForSession($id, $data, $request->input('correction_note'), auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "{$saved} catatan presensi berhasil dikoreksi.");
    }

    protected function validateAttendancePayload(Request $request): array
    {
        $validated = $request->validate([
            'attendances' => ['required', 'array'],
            'attendances.*.status' => ['required', Rule::in(array_keys(Attendance::STATUSES))],
            'attendances.*.note' => ['nullable', 'string', 'max:1000'],
        ]);

        return $validated['attendances'];
    }

    protected function canManageAttendance(): bool
    {
        $role = auth()->user()->role?->slug;

        return in_array($role, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi', 'dosen'], true);
    }

    protected function canCorrectAttendance(): bool
    {
        $role = auth()->user()->role?->slug;

        return in_array($role, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi'], true);
    }

    protected function ensureCanManageAttendance(): void
    {
        if (! $this->canManageAttendance()) {
            abort(403, 'Anda tidak memiliki izin untuk menginput presensi.');
        }
    }

    protected function ensureCanCorrectAttendance(): void
    {
        if (! $this->canCorrectAttendance()) {
            abort(403, 'Koreksi presensi setelah sesi ditutup hanya dapat dilakukan admin prodi/akademik.');
        }
    }
}
