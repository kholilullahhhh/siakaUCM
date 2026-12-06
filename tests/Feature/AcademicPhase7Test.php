<?php

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\BillingType;
use App\Models\Faculty;
use App\Models\Menu;
use App\Models\PaymentRecord;
use App\Models\Role;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\SettingService;
use Database\Seeders\AcademicPhase7Seeder;
use Database\Seeders\SiaKaRoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function phase7Admin(): User
{
    $role = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin']);

    return User::factory()->create(['role_id' => $role->id]);
}

function phase7Program(string $code = 'TI', string $facultyCode = 'FT'): StudyProgram
{
    $faculty = Faculty::firstOrCreate(['code' => $facultyCode], ['name' => 'Fakultas '.$facultyCode, 'is_active' => true]);
    $level = AcademicLevel::firstOrCreate(['code' => 'S1'], ['name' => 'Sarjana', 'is_active' => true]);

    return StudyProgram::firstOrCreate(['code' => $code], [
        'faculty_id' => $faculty->id,
        'academic_level_id' => $level->id,
        'name' => 'Program Studi '.$code,
        'is_active' => true,
    ]);
}

function phase7Student(StudyProgram $program, string $nim, string $status = 'active', ?User $user = null, int $entryYear = 2025): Student
{
    return Student::create([
        'user_id' => $user?->id,
        'nim' => $nim,
        'name' => 'Mahasiswa '.$nim,
        'study_program_id' => $program->id,
        'entry_year' => $entryYear,
        'status' => $status,
    ]);
}

function phase7RoleWithMenus(string $slug, array $permissions): Role
{
    $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst(str_replace('-', ' ', $slug))]);

    foreach ($permissions as $menuSlug => $abilities) {
        $menu = Menu::firstOrCreate(['slug' => $menuSlug], [
            'name' => 'Menu '.$menuSlug,
            'path' => '/'.str_replace('.', '/', $menuSlug),
            'order_no' => 99,
        ]);

        $role->menus()->syncWithoutDetaching([
            $menu->id => [
                'can_create' => $abilities['create'] ?? false,
                'can_read' => $abilities['read'] ?? false,
                'can_update' => $abilities['update'] ?? false,
                'can_delete' => $abilities['delete'] ?? false,
            ],
        ]);
    }

    return $role;
}

beforeEach(function () {
    $this->seed(AcademicPhase7Seeder::class);
    Storage::fake('local');
    $this->admin = phase7Admin();
    $this->program = phase7Program();
    $this->otherProgram = phase7Program('SI', 'FT2');
    $this->year = AcademicYear::firstOrCreate(['code' => '2025/2026'], [
        'name' => 'Tahun Akademik 2025/2026',
        'start_date' => now()->subMonths(5)->toDateString(),
        'end_date' => now()->addMonths(5)->toDateString(),
        'is_active' => true,
    ]);
    $this->semester = Semester::firstOrCreate(['code' => '2025/2026-GANJIL'], [
        'academic_year_id' => $this->year->id,
        'name' => 'Semester Ganjil 2025/2026',
        'type' => 'ganjil',
        'start_date' => now()->subMonths(5)->toDateString(),
        'end_date' => now()->addMonths(5)->toDateString(),
        'registration_start' => now()->subWeek()->toDateString(),
        'registration_end' => now()->addWeek()->toDateString(),
        'krs_start' => now()->subWeek()->toDateString(),
        'krs_end' => now()->addWeek()->toDateString(),
        'is_active' => true,
    ]);
    $this->billingType = BillingType::firstOrCreate(['code' => 'UKT'], [
        'name' => 'Uang Kuliah Tunggal',
        'default_amount' => 100,
        'is_active' => true,
    ]);
});

test('phase 7 index and create pages render', function () {
    foreach (['billing-types', 'student-bills', 'payment-records', 'announcements'] as $route) {
        $this->actingAs($this->admin)->get(route($route.'.index'))->assertOk();
        $this->actingAs($this->admin)->get(route($route.'.create'))->assertOk();
    }

    $this->actingAs($this->admin)->get(route('reports.students.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('reports.lecturers.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('reports.academic.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('reports.finance.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('notifications.index'))->assertOk();
});

test('bill generation payment verification proof and status recalculation', function () {
    $studentRole = Role::firstOrCreate(['slug' => 'mahasiswa'], ['name' => 'Mahasiswa']);
    $studentUser = User::factory()->create(['role_id' => $studentRole->id]);
    foreach (['student-bills.index', 'payment-records.index'] as $slug) {
        $menu = Menu::where('slug', $slug)->first();
        $studentRole->menus()->syncWithoutDetaching([
            $menu->id => ['can_create' => true, 'can_read' => true, 'can_update' => false, 'can_delete' => false],
        ]);
    }

    $student = phase7Student($this->program, '2025101', 'active', $studentUser);
    phase7Student($this->program, '2025102', 'leave');

    $this->actingAs($this->admin)
        ->post(route('student-bills.generate'), [
            'semester_id' => $this->semester->id,
            'billing_type_id' => $this->billingType->id,
            'study_program_id' => $this->program->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $bill = StudentBill::where('student_id', $student->id)->first();
    expect($bill)->not->toBeNull()
        ->and((float) $bill->amount)->toBe(100.0)
        ->and($bill->status)->toBe('unpaid');

    $this->assertDatabaseHas('notifications', [
        'notifiable_type' => User::class,
        'notifiable_id' => $studentUser->id,
    ]);

    $proof = UploadedFile::fake()->createWithContent('bukti.pdf', '%PDF-1.4 test');

    $this->actingAs($studentUser)
        ->post(route('payment-records.store'), [
            'student_bill_id' => $bill->id,
            'amount' => 40,
            'paid_at' => now()->format('Y-m-d H:i:s'),
            'method' => 'Transfer',
            'reference_no' => 'REF-001',
            'proof' => $proof,
        ])
        ->assertSessionHasNoErrors();

    $payment = PaymentRecord::where('reference_no', 'REF-001')->first();
    expect($payment->status)->toBe('pending')
        ->and($payment->proof_path)->not->toBeNull();

    $this->actingAs($studentUser)
        ->get(route('payment-records.proof', $payment))
        ->assertOk();

    $this->actingAs($this->admin)
        ->post(route('payment-records.verify', $payment))
        ->assertSessionHasNoErrors();

    expect($bill->fresh()->status)->toBe('partial');

    $second = PaymentRecord::create([
        'student_bill_id' => $bill->id,
        'amount' => 60,
        'paid_at' => now(),
        'method' => 'Transfer',
        'reference_no' => 'REF-002',
        'status' => 'pending',
    ]);

    $this->actingAs($this->admin)
        ->post(route('payment-records.verify', $second))
        ->assertSessionHasNoErrors();

    expect($bill->fresh()->status)->toBe('paid');
});

test('payment rejection requires a note and does not settle the bill', function () {
    $student = phase7Student($this->program, '2025201');
    $bill = StudentBill::create([
        'student_id' => $student->id,
        'semester_id' => $this->semester->id,
        'billing_type_id' => $this->billingType->id,
        'amount' => 100,
        'status' => 'unpaid',
    ]);
    $payment = PaymentRecord::create([
        'student_bill_id' => $bill->id,
        'amount' => 100,
        'paid_at' => now(),
        'status' => 'pending',
    ]);

    $this->actingAs($this->admin)
        ->post(route('payment-records.reject', $payment), [])
        ->assertSessionHasErrors('notes');

    $this->actingAs($this->admin)
        ->post(route('payment-records.reject', $payment), ['notes' => 'Bukti tidak terbaca'])
        ->assertSessionHasNoErrors();

    expect($payment->fresh()->status)->toBe('rejected')
        ->and($bill->fresh()->status)->toBe('unpaid');
});

test('finance requirement blocks registration only when setting is enabled', function () {
    Setting::updateOrCreate(
        ['key' => 'academic.registration_requires_payment'],
        ['value' => '1', 'group' => 'academic', 'type' => 'boolean', 'label' => 'Registrasi Memerlukan Syarat Pembayaran']
    );
    app(SettingService::class)->clearCache();

    $student = phase7Student($this->program, '2025301');
    $bill = StudentBill::create([
        'student_id' => $student->id,
        'semester_id' => $this->semester->id,
        'billing_type_id' => $this->billingType->id,
        'amount' => 100,
        'status' => 'unpaid',
    ]);

    $this->actingAs($this->admin)
        ->post(route('student-registrations.store'), [
            'student_id' => $student->id,
            'semester_id' => $this->semester->id,
        ])
        ->assertSessionHasErrors('student_id');

    $bill->update(['status' => 'paid']);

    $this->actingAs($this->admin)
        ->post(route('student-registrations.store'), [
            'student_id' => $student->id,
            'semester_id' => $this->semester->id,
        ])
        ->assertSessionHasNoErrors();
});

test('announcements respect targets schedule and read tracking', function () {
    $role = phase7RoleWithMenus('mahasiswa', [
        'announcements.index' => ['read' => true],
        'notifications.index' => ['read' => true],
    ]);

    $studentUser = User::factory()->create(['role_id' => $role->id, 'study_program_id' => $this->program->id]);
    $student = phase7Student($this->program, '2025401', 'active', $studentUser, 2025);

    $this->actingAs($this->admin)
        ->post(route('announcements.store'), [
            'title' => 'Pengumuman Prodi TI',
            'content' => 'Isi pengumuman prodi.',
            'audience_scope' => 'study_program',
            'target_ids' => [$this->program->id],
            'is_active' => 1,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(route('announcements.store'), [
            'title' => 'Pengumuman Prodi Lain',
            'content' => 'Tidak untuk TI.',
            'audience_scope' => 'study_program',
            'target_ids' => [$this->otherProgram->id],
            'is_active' => 1,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(route('announcements.store'), [
            'title' => 'Pengumuman Masa Depan',
            'content' => 'Belum tayang.',
            'audience_scope' => 'all',
            'publish_start' => now()->addDay()->format('Y-m-d H:i:s'),
            'is_active' => 1,
        ])
        ->assertSessionHasNoErrors();

    $visible = $this->actingAs($studentUser)->get(route('announcements.index'));
    $visible->assertOk()
        ->assertSee('Pengumuman Prodi TI')
        ->assertDontSee('Pengumuman Prodi Lain')
        ->assertDontSee('Pengumuman Masa Depan');

    $announcement = Announcement::where('title', 'Pengumuman Prodi TI')->first();

    $this->actingAs($studentUser)
        ->get(route('announcements.show', $announcement))
        ->assertOk()
        ->assertSee('Isi pengumuman prodi.');

    $this->assertDatabaseHas('announcement_reads', [
        'announcement_id' => $announcement->id,
        'user_id' => $studentUser->id,
    ]);

    $this->actingAs($studentUser)->get(route('notifications.index'))->assertOk();
});

test('reports respect scope and export downloads', function () {
    phase7Student($this->program, '2025501');
    phase7Student($this->otherProgram, '2025502');

    $role = phase7RoleWithMenus('admin-prodi', [
        'reports.students.index' => ['read' => true],
    ]);
    $user = User::factory()->create(['role_id' => $role->id, 'study_program_id' => $this->program->id]);

    $this->actingAs($user)
        ->get(route('reports.students.index'))
        ->assertOk()
        ->assertSee('2025501')
        ->assertDontSee('2025502');

    $response = $this->actingAs($user)->get(route('reports.students.export'));
    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('laporan-mahasiswa');
});

test('dashboard summary renders scoped siaka statistics', function () {
    phase7Student($this->program, '2025601');
    phase7Student($this->otherProgram, '2025602');

    $role = phase7RoleWithMenus('admin-prodi', [
        'reports.students.index' => ['read' => true],
    ]);
    $user = User::factory()->create(['role_id' => $role->id, 'study_program_id' => $this->program->id]);
    $semester = clone $this->semester;
    $semester->update(['is_active' => true]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Administrator')
        ->assertSee($this->semester->name);
});

test('academic phase 7 seeder is idempotent', function () {
    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicPhase7Seeder::class);

    expect(Menu::whereIn('slug', [
        'billing-types.index',
        'student-bills.index',
        'payment-records.index',
        'announcements.index',
        'notifications.index',
        'reports.students.index',
        'reports.lecturers.index',
        'reports.academic.index',
        'reports.finance.index',
    ])->count())->toBe(9);

    $menuCount = Menu::count();
    $roleMenuCount = DB::table('role_menu')->count();

    $this->seed(AcademicPhase7Seeder::class);

    expect(Menu::count())->toBe($menuCount)
        ->and(DB::table('role_menu')->count())->toBe($roleMenuCount);

    $this->assertDatabaseHas('settings', ['key' => 'academic.registration_requires_payment', 'value' => '0']);
});

test('seeded phase 7 menus render in the sidebar', function () {
    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(AcademicPhase7Seeder::class);

    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Keuangan')
        ->assertSee('Tagihan Mahasiswa')
        ->assertSee('Pengumuman')
        ->assertSee('Laporan Mahasiswa');
});
