<?php

use App\Models\AcademicLevel;
use App\Models\Faculty;
use App\Models\HeroSlide;
use App\Models\LandingPage;
use App\Models\Menu;
use App\Models\NewsArticle;
use App\Models\OrganizationAppointment;
use App\Models\OrganizationPeriod;
use App\Models\OrganizationPerson;
use App\Models\OrganizationPosition;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Seeders\LandingContentSeeder;
use Database\Seeders\LandingPageSeeder;
use Database\Seeders\SiaKaRoleSeeder;

function landingAdmin(): User
{
    $role = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin']);

    return User::factory()->create(['role_id' => $role->id]);
}

function landingProgram(): StudyProgram
{
    $faculty = Faculty::firstOrCreate(['code' => 'FT'], [
        'name' => 'Fakultas Teknik Uji',
        'slug' => 'fakultas-teknik-uji',
        'description' => 'Deskripsi fakultas uji.',
        'is_active' => true,
    ]);
    $level = AcademicLevel::firstOrCreate(['code' => 'S1'], ['name' => 'Sarjana', 'is_active' => true]);

    return StudyProgram::firstOrCreate(['code' => 'TI'], [
        'faculty_id' => $faculty->id,
        'academic_level_id' => $level->id,
        'name' => 'Teknik Informatika Uji',
        'slug' => 'teknik-informatika-uji',
        'description' => 'Deskripsi program studi uji.',
        'is_active' => true,
    ]);
}

beforeEach(function () {
    $this->seed(SiaKaRoleSeeder::class);
    $this->seed(LandingPageSeeder::class);
    $this->admin = landingAdmin();
});

test('public landing, profile and published news are accessible without login', function () {
    $this->get(route('landing.home'))
        ->assertOk()
        ->assertSee('Selamat Datang di Universitas Cokroaminoto Makassar');

    $this->get(route('landing.profile'))->assertOk()->assertSee('Profil Universitas');
    $this->get(route('landing.vision-mission'))->assertOk()->assertSee('Visi dan Misi');

    $this->get(route('landing.news.index'))
        ->assertOk()
        ->assertSee('Selamat Datang di Website Universitas');

    $article = NewsArticle::where('slug', 'selamat-datang-di-website-universitas')->first();
    $this->get(route('landing.news.show', $article->slug))
        ->assertOk()
        ->assertSee('konten placeholder');
});

test('draft news is not visible publicly', function () {
    NewsArticle::create([
        'title' => 'Berita Draft Rahasia',
        'slug' => 'berita-draft-rahasia',
        'content' => '<p>Draft</p>',
        'status' => 'draft',
    ]);

    $this->get(route('landing.news.index'))
        ->assertOk()
        ->assertDontSee('Berita Draft Rahasia');

    $this->get(route('landing.news.show', 'berita-draft-rahasia'))->assertNotFound();
});

test('faculty and study program public detail pages use slugs', function () {
    $program = landingProgram();

    $this->get(route('landing.faculties.index'))
        ->assertOk()
        ->assertSee('Fakultas Teknik Uji');

    $this->get(route('landing.faculties.show', $program->faculty->slug))
        ->assertOk()
        ->assertSee('Teknik Informatika Uji');

    $this->get(route('landing.study-programs.show', $program->slug))
        ->assertOk()
        ->assertSee('Deskripsi program studi uji');
});

test('draft hero slide does not appear until published through cms', function () {
    $this->actingAs($this->admin)
        ->post(route('landing-hero-slides.store'), [
            'title' => 'Slide Kampanye Uji',
            'description' => 'Deskripsi uji',
            'sort_order' => 99,
            'status' => 'draft',
            'is_visible' => 1,
        ])
        ->assertSessionHasNoErrors();

    $this->get(route('landing.home'))->assertDontSee('Slide Kampanye Uji');

    $slide = HeroSlide::where('title', 'Slide Kampanye Uji')->first();

    $this->actingAs($this->admin)
        ->post(route('landing-hero-slides.publish', $slide))
        ->assertSessionHasNoErrors();

    $this->get(route('landing.home'))->assertSee('Slide Kampanye Uji');
});

test('cms permission blocks users without the landing menu', function () {
    $role = Role::firstOrCreate(['slug' => 'landing-viewer'], ['name' => 'Landing Viewer']);
    $user = User::factory()->create(['role_id' => $role->id]);
    $menu = Menu::where('slug', 'landing-hero-slides.index')->first();
    $role->menus()->syncWithoutDetaching([
        $menu->id => ['can_create' => false, 'can_read' => true, 'can_update' => false, 'can_delete' => false],
    ]);

    $this->actingAs($user)->get(route('landing-hero-slides.index'))->assertOk();
    $this->actingAs($user)->get(route('landing-hero-slides.create'))->assertForbidden();
});

test('news content is sanitized before storage', function () {
    $this->actingAs($this->admin)
        ->post(route('news-articles.store'), [
            'title' => 'Berita Aman',
            'content' => '<p onclick="alert(1)">Isi aman</p><script>alert(1)</script>',
            'status' => 'published',
            'published_at' => now()->format('Y-m-d H:i:s'),
        ])
        ->assertSessionHasNoErrors();

    $article = NewsArticle::where('title', 'Berita Aman')->first();

    expect($article->content)->not->toContain('<script>')
        ->and($article->content)->not->toContain('onclick')
        ->and($article->content)->toContain('Isi aman');
});

test('organization chart rejects cycles and invalid parents', function () {
    $period = OrganizationPeriod::firstOrCreate(
        ['name' => 'Periode Uji'],
        ['start_date' => now()->toDateString(), 'status' => 'draft', 'is_active' => false]
    );
    $rektor = OrganizationPosition::create([
        'organization_period_id' => $period->id,
        'position_name' => 'Rektor Uji',
        'level' => 0,
        'status' => 'draft',
    ]);
    $wakil = OrganizationPosition::create([
        'organization_period_id' => $period->id,
        'parent_id' => $rektor->id,
        'position_name' => 'Wakil Uji',
        'level' => 1,
        'status' => 'draft',
    ]);

    $this->actingAs($this->admin)
        ->put(route('organization-positions.update', $rektor), [
            'organization_period_id' => $period->id,
            'parent_id' => $wakil->id,
            'position_name' => 'Rektor Uji',
            'status' => 'draft',
        ])
        ->assertSessionHasErrors('parent_id');

    expect($rektor->fresh()->parent_id)->toBeNull();
});

test('copying an organization period preserves structure without appointments', function () {
    $period = OrganizationPeriod::create([
        'name' => 'Periode Sumber Uji',
        'start_date' => now()->subYear()->toDateString(),
        'status' => 'published',
        'is_active' => false,
    ]);
    $rektor = OrganizationPosition::create([
        'organization_period_id' => $period->id,
        'position_name' => 'Rektor Sumber',
        'level' => 0,
        'status' => 'published',
    ]);
    $wakil = OrganizationPosition::create([
        'organization_period_id' => $period->id,
        'parent_id' => $rektor->id,
        'position_name' => 'Wakil Sumber',
        'level' => 1,
        'status' => 'published',
    ]);
    $person = OrganizationPerson::create(['full_name' => 'Pejabat Sumber']);
    OrganizationAppointment::create([
        'organization_position_id' => $rektor->id,
        'organization_person_id' => $person->id,
        'start_date' => now()->subYear()->toDateString(),
        'status' => 'published',
    ]);

    $this->actingAs($this->admin)
        ->post(route('organization-periods.copy', $period), [
            'name' => 'Periode Salinan Uji',
            'start_date' => now()->toDateString(),
        ])
        ->assertSessionHasNoErrors();

    $copy = OrganizationPeriod::where('name', 'Periode Salinan Uji')->first();
    $copiedPositions = $copy->positions()->get();

    expect($copiedPositions)->toHaveCount(2)
        ->and($copiedPositions->firstWhere('position_name', 'Wakil Sumber')->parent_id)
        ->toBe($copiedPositions->firstWhere('position_name', 'Rektor Sumber')->id)
        ->and(OrganizationAppointment::whereIn('organization_position_id', $copiedPositions->pluck('id'))->count())->toBe(0);
});

test('published organization chart is visible publicly with placeholder nodes', function () {
    $this->get(route('landing.organization-chart'))
        ->assertOk()
        ->assertSee('Struktur Organisasi')
        ->assertSee('Rektor (Placeholder)');
});

test('landing page uses the scoped public design system and seo metadata', function () {
    $this->get(route('landing.home'))
        ->assertOk()
        ->assertSee('class="public-landing ', false)
        ->assertSee('property="og:title"', false)
        ->assertSee('rel="canonical"', false)
        ->assertSee('Lewati ke konten utama')
        ->assertSee('hero-01-jembatan-kampus', false)
        ->assertSee('Ilustrasi suasana kampus');
});

test('content seeder downgrades placeholder content and creates verification drafts', function () {
    $this->seed(LandingContentSeeder::class);

    expect(LandingPage::where('page_key', 'profil')->value('status'))->toBe('needs_verification')
        ->and(LandingPage::where('page_key', 'tentang')->value('status'))->toBe('needs_verification')
        ->and(LandingPage::where('page_key', 'sambutan')->value('status'))->toBe('needs_verification')
        ->and(HeroSlide::value('subtitle'))->not->toContain('placeholder')
        ->and(NewsArticle::value('status'))->toBe('needs_verification')
        ->and(HeroSlide::count())->toBeGreaterThanOrEqual(4);

    $this->get(route('landing.profile'))->assertNotFound();

    $this->get(route('landing.home'))
        ->assertOk()
        ->assertSee('Ruang Belajar')
        ->assertSee('Jelajah UCM')
        ->assertSee('Lukman Daris')
        ->assertDontSee('href="'.route('landing.profile').'"', false);

    $this->get(route('landing.organization-chart'))
        ->assertOk()
        ->assertSee('Lukman Daris');
});

test('contact page renders the question form with verification notice', function () {
    $this->get(route('landing.contact'))
        ->assertOk()
        ->assertSee('id="contactForm"', false)
        ->assertSee('Formulir Pertanyaan')
        ->assertSee('Informasi kontak sedang dikonfirmasi');
});
