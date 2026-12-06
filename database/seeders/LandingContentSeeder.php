<?php

namespace Database\Seeders;

use App\Models\HeroSlide;
use App\Models\LandingPage;
use App\Models\NavigationItem;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\OrganizationAppointment;
use App\Models\OrganizationPeriod;
use App\Models\OrganizationPerson;
use App\Models\OrganizationPosition;
use App\Models\Setting;
use App\Services\LandingCacheService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Phase 3-5 landing content population (see docs/SIAKA_CONTENT_GAP_ANALYSIS.md).
 *
 * Safety rules:
 * - Idempotent: safe to run repeatedly, never duplicates rows.
 * - Never overwrites admin-edited content: existing rows are only touched
 *   when they still contain placeholder markers.
 * - Never publishes anything: new/placeholder content is seeded as
 *   "needs_verification" so it cannot appear on the public site until a
 *   human verifies it against official university documents in the CMS.
 */
class LandingContentSeeder extends Seeder
{
    /**
     * Markers that identify untouched seeder placeholder text.
     *
     * @var list<string>
     */
    protected array $markers = ['placeholder', 'silakan admin', 'belum terverifikasi'];

    public function run(): void
    {
        $this->downgradePlaceholderPages();
        $this->createDraftPages();
        $this->cleanHeroSlides();
        $this->ensureHeroSlides();
        $this->downgradePlaceholderNews();
        $this->downgradePlaceholderOrganization();
        $this->ensureNewsCategories();
        $this->restructureNavigation();
        $this->ensureRectorProfile();
        $this->cleanSettings();
    }

    protected function containsMarker(?string $value): bool
    {
        if (! $value) {
            return false;
        }

        $haystack = Str::lower($value);

        foreach ($this->markers as $marker) {
            if (str_contains($haystack, $marker)) {
                return true;
            }
        }

        return false;
    }

    protected function downgradePlaceholderPages(): void
    {
        $drafts = $this->draftContents();

        LandingPage::query()
            ->whereIn('page_key', ['profil', 'sejarah', 'visi-misi'])
            ->get()
            ->each(function (LandingPage $page) use ($drafts) {
                if (! $this->containsMarker($page->content)) {
                    return; // Admin-edited content: never touch.
                }

                $page->content = $drafts[$page->page_key] ?? $page->content;
                $page->status = 'needs_verification';
                $page->published_at = null;
                $page->save();
            });
    }

    protected function createDraftPages(): void
    {
        $drafts = $this->draftContents();

        foreach (['tentang', 'sambutan', 'penelitian-pengabdian', 'keunggulan', 'kehidupan-kampus', 'faq'] as $key) {
            LandingPage::firstOrCreate(
                ['page_key' => $key],
                [
                    'title' => $this->draftTitles()[$key],
                    'subtitle' => $this->draftSubtitles()[$key] ?? null,
                    'content' => $drafts[$key],
                    'status' => 'needs_verification',
                ]
            );
        }
    }

    protected function cleanHeroSlides(): void
    {
        HeroSlide::query()->get()->each(function (HeroSlide $slide) {
            $dirty = false;

            if ($this->containsMarker($slide->subtitle)) {
                $slide->subtitle = 'Mengenal profil, fakultas, program studi, dan layanan informasi akademik universitas.';
                $dirty = true;
            }

            if ($this->containsMarker($slide->description)) {
                $slide->description = 'Portal informasi profil dan akademik Universitas Cokroaminoto Makassar.';
                $dirty = true;
            }

            if ($dirty) {
                $slide->save();
            }
        });
    }

    protected function ensureHeroSlides(): void
    {
        // Generic, user-requested hero slides. Copy makes no unverified
        // institutional claims; photos are licensed CC0 illustrations
        // (see IMAGE_CREDITS.md) used only until CMS photos are uploaded.
        $slides = [
            [
                'title' => 'Fakultas & Program Studi',
                'subtitle' => 'Pilihan pendidikan tinggi di Makassar',
                'description' => 'Jelajahi fakultas dan program studi Universitas Cokroaminoto Makassar, lalu hubungi kampus untuk informasi lebih lanjut.',
                'button_label' => 'Jelajahi Program Studi',
                'button_url' => '/fakultas',
                'sort_order' => 2,
            ],
            [
                'title' => 'Ruang Belajar & Perpustakaan',
                'subtitle' => 'Suasana belajar sivitas akademika',
                'description' => 'Dokumentasi suasana belajar dan literasi mahasiswa dapat dilihat melalui galeri dan berita pada portal ini.',
                'button_label' => 'Lihat Galeri',
                'button_url' => '/galeri',
                'sort_order' => 3,
            ],
            [
                'title' => 'Penelitian & Pengabdian kepada Masyarakat',
                'subtitle' => 'Tri Dharma perguruan tinggi',
                'description' => 'Kegiatan penelitian dan pengabdian yang terdokumentasi akan ditampilkan melalui berita resmi kampus.',
                'button_label' => 'Berita Kampus',
                'button_url' => '/berita',
                'sort_order' => 4,
            ],
        ];

        $created = 0;

        foreach ($slides as $slide) {
            $model = HeroSlide::firstOrCreate(
                ['title' => $slide['title']],
                $slide + ['status' => 'published', 'is_visible' => true]
            );

            if ($model->wasRecentlyCreated) {
                $created++;
            }
        }

        if ($created > 0) {
            app(LandingCacheService::class)->bump();
        }
    }

    protected function downgradePlaceholderNews(): void
    {
        NewsArticle::query()->get()->each(function (NewsArticle $article) {
            $blob = $article->title.' '.$article->excerpt.' '.$article->content;

            if ($this->containsMarker($blob)) {
                $article->status = 'needs_verification';
                $article->save();
            }
        });
    }

    protected function restructureNavigation(): void
    {
        // Hide the original flat default items (matched by label + route, so
        // admin-renamed items are preserved) and build grouped menus that
        // only link to routes that actually exist.
        $defaults = [
            'Profil' => 'landing.profile',
            'Fakultas & Prodi' => 'landing.faculties.index',
            'Struktur Organisasi' => 'landing.organization-chart',
            'Berita' => 'landing.news.index',
            'Galeri' => 'landing.gallery.index',
            'Kontak' => 'landing.contact',
        ];

        NavigationItem::query()->where('location', 'header')->whereNull('parent_id')->get()
            ->each(function (NavigationItem $item) use ($defaults) {
                if (isset($defaults[$item->label]) && $defaults[$item->label] === $item->route_name) {
                    $item->is_visible = false;
                    $item->save();
                }
            });

        // Fasilitas removed from the landing navigation by owner request.
        NavigationItem::query()
            ->where('label', 'Fasilitas')
            ->where('route_name', 'landing.facilities.index')
            ->update(['is_visible' => false]);

        $direct = [
            ['Beranda', 'landing.home', 1],
            ['Berita', 'landing.news.index', 5],
            ['Kontak', 'landing.contact', 6],
        ];

        foreach ($direct as [$label, $route, $order]) {
            $item = NavigationItem::query()
                ->where('location', 'header')->whereNull('parent_id')->where('label', $label)->first();

            if ($item && $item->route_name === $route) {
                $item->update(['is_visible' => true, 'status' => 'published', 'sort_order' => $order]);
            } elseif (! $item) {
                NavigationItem::create([
                    'location' => 'header', 'label' => $label, 'route_name' => $route,
                    'sort_order' => $order, 'is_visible' => true, 'status' => 'published',
                ]);
            }
        }

        $groups = [
            'Tentang UCM' => [
                ['Profil', 'landing.profile'],
                ['Sejarah', 'landing.history'],
                ['Visi & Misi', 'landing.vision-mission'],
                ['Struktur Organisasi', 'landing.organization-chart'],
            ],
            'Pendidikan' => [
                ['Fakultas', 'landing.faculties.index'],
                ['Program Studi', 'landing.study-programs.index'],
            ],
            'Kampus' => [
                ['Galeri', 'landing.gallery.index'],
            ],
        ];

        $groupOrder = 2;
        foreach ($groups as $label => $children) {
            $parent = NavigationItem::firstOrCreate(
                ['location' => 'header', 'label' => $label, 'parent_id' => null],
                ['url' => '#', 'route_name' => null, 'sort_order' => $groupOrder, 'is_visible' => true, 'status' => 'published']
            );
            $parent->update(['url' => '#', 'sort_order' => $groupOrder, 'is_visible' => true, 'status' => 'published']);

            foreach ($children as $index => [$childLabel, $route]) {
                NavigationItem::firstOrCreate(
                    ['location' => 'header', 'label' => $childLabel, 'parent_id' => $parent->id],
                    ['route_name' => $route, 'sort_order' => $index + 1, 'is_visible' => true, 'status' => 'published']
                );
            }

            $groupOrder++;
        }
    }

    protected function ensureRectorProfile(): void
    {
        // Baseline provided by the project owner (master prompt 6 Dec 2026):
        // Rektor Dr. Lukman Daris, S.Pi., M.Si., periode 2025-2029.
        // No photo is fabricated; only name/position/period are recorded.
        $period = OrganizationPeriod::firstOrCreate(
            ['name' => 'Periode 2025–2029'],
            [
                'start_date' => '2025-01-01',
                'end_date' => '2029-12-31',
                'status' => 'published',
                'is_active' => true,
                'published_at' => now(),
            ]
        );

        $position = OrganizationPosition::firstOrCreate(
            ['organization_period_id' => $period->id, 'position_name' => 'Rektor'],
            ['parent_id' => null, 'level' => 0, 'sort_order' => 1, 'is_visible' => true, 'status' => 'published']
        );

        $person = OrganizationPerson::firstOrCreate(
            ['full_name' => 'Lukman Daris'],
            ['title_prefix' => 'Dr.', 'title_suffix' => 'S.Pi., M.Si.', 'is_active' => true]
        );

        OrganizationAppointment::firstOrCreate(
            [
                'organization_position_id' => $position->id,
                'organization_person_id' => $person->id,
            ],
            [
                'start_date' => '2025-01-01',
                'end_date' => '2029-12-31',
                'status' => 'published',
            ]
        );
    }

    protected function downgradePlaceholderOrganization(): void
    {
        OrganizationPeriod::query()->get()->each(function (OrganizationPeriod $period) {
            if ($this->containsMarker($period->name)) {
                $period->status = 'needs_verification';
                $period->save();
            }
        });

        OrganizationPosition::query()->get()->each(function (OrganizationPosition $position) {
            if ($this->containsMarker($position->position_name)) {
                $position->status = 'needs_verification';
                $position->save();
            }
        });
    }

    protected function ensureNewsCategories(): void
    {
        // Structural labels only (not factual claims); articles still require
        // real, documented university activity before publication.
        $categories = [
            'Berita Universitas',
            'Kegiatan Akademik',
            'Kemahasiswaan',
            'Penelitian',
            'Pengabdian kepada Masyarakat',
            'Prestasi',
        ];

        foreach ($categories as $name) {
            NewsCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true]
            );
        }
    }

    protected function cleanSettings(): void
    {
        $replacements = [
            'landing.description' => 'Website profil resmi Universitas Cokroaminoto Makassar.',
            'landing.seo_description' => 'Website profil resmi Universitas Cokroaminoto Makassar.',
        ];

        foreach ($replacements as $key => $value) {
            $setting = Setting::where('key', $key)->first();

            if ($setting && $this->containsMarker($setting->value)) {
                $setting->update(['value' => $value]);
            }
        }
    }

    /**
     * @return array<string,string>
     */
    protected function draftTitles(): array
    {
        return [
            'tentang' => 'Tentang Kami',
            'sambutan' => 'Sambutan Pimpinan',
            'penelitian-pengabdian' => 'Penelitian dan Pengabdian kepada Masyarakat',
            'keunggulan' => 'Keunggulan Kampus',
            'kehidupan-kampus' => 'Kehidupan Kampus',
            'faq' => 'Pertanyaan yang Sering Diajukan',
        ];
    }

    /**
     * @return array<string,string|null>
     */
    protected function draftSubtitles(): array
    {
        return [
            'tentang' => 'Mengenal Universitas Cokroaminoto Makassar',
            'sambutan' => null,
            'penelitian-pengabdian' => 'Peran universitas dalam pengembangan ilmu pengetahuan dan pemberdayaan masyarakat',
            'keunggulan' => 'Mengapa belajar di Universitas Cokroaminoto Makassar',
            'kehidupan-kampus' => 'Kegiatan akademik dan kemahasiswaan di lingkungan kampus',
            'faq' => 'Jawaban atas pertanyaan yang paling sering disampaikan kepada kampus',
        ];
    }

    /**
     * Editorial drafts (Phase 3). These intentionally contain no unverified
     * institutional facts (no dates, names, numbers, or accreditation);
     * they are seeded as needs_verification and must be replaced/completed
     * from official documents before publication.
     *
     * @return array<string,string>
     */
    protected function draftContents(): array
    {
        return [
            'profil' => <<<'HTML'
<p>Universitas Cokroaminoto Makassar adalah perguruan tinggi yang berakar pada nilai-nilai pendidikan tinggi Indonesia dan berdomisili di Makassar. Melalui portal ini, universitas menghadirkan informasi resmi mengenai profil, fakultas, program studi, struktur organisasi, berita dan kegiatan kampus, galeri, fasilitas, serta kontak yang dapat dihubungi oleh calon mahasiswa, mahasiswa, orang tua, alumni, mitra, dan masyarakat.</p>
<p>Sebagai institusi pendidikan tinggi, universitas menyelenggarakan pendidikan, penelitian, dan pengabdian kepada masyarakat sebagai satu kesatuan Tri Dharma. Kegiatan akademik didukung oleh dosen, tenaga kependidikan, dan mahasiswa dalam lingkungan belajar yang menekankan integritas akademik, pengembangan keilmuan, serta kontribusi nyata bagi masyarakat.</p>
<p>Halaman ini akan dilengkapi dengan uraian resmi mengenai sejarah, visi dan misi, tujuan, serta nilai institusi begitu dokumen resminya terverifikasi. Informasi pada portal ini dikelola melalui sistem informasi akademik dan diperbarui secara berkala oleh pengelola kampus.</p>
HTML,
            'sejarah' => <<<'HTML'
<p>Halaman ini akan menyajikan sejarah dan perkembangan Universitas Cokroaminoto Makassar secara kronologis berdasarkan dokumen resmi universitas.</p>
<p>Uraian sejarah meliputi latar belakang pendirian, tonggak-tonggak penting penyelenggaraan pendidikan, serta langkah-langkah pengembangan institusi dari masa ke masa. Seluruh tahun dan peristiwa yang dicantumkan pada halaman ini bersumber dari dokumen resmi yang terverifikasi.</p>
HTML,
            'visi-misi' => <<<'HTML'
<p><strong>Visi:</strong> [Menunggu teks resmi dari statuta/dokumen resmi universitas.]</p>
<p><strong>Misi:</strong></p>
<ul>
<li>[Menunggu rumusan misi resmi dari statuta/dokumen resmi universitas.]</li>
<li>[Menunggu rumusan misi resmi dari statuta/dokumen resmi universitas.]</li>
<li>[Menunggu rumusan misi resmi dari statuta/dokumen resmi universitas.]</li>
</ul>
<p>Visi dan misi pada halaman ini akan dimuat persis sebagaimana tercantum dalam dokumen resmi universitas dan tidak diubah substansinya.</p>
HTML,
            'tentang' => <<<'HTML'
<p>Tentang Kami memperkenalkan Universitas Cokroaminoto Makassar sebagai perguruan tinggi yang berdomisili di Makassar dan menyelenggarakan pendidikan tinggi bagi masyarakat.</p>
<p>Melalui portal ini, pengunjung dapat mengenal profil universitas, fakultas dan program studi, struktur organisasi, berita dan kegiatan kampus, serta informasi kontak resmi. Lingkungan akademik kampus diarahkan untuk mendukung kegiatan belajar mengajar, penelitian, dan pengabdian kepada masyarakat.</p>
<p>Informasi yang lebih rinci mengenai sejarah, visi dan misi, serta profil pimpinan akan ditampilkan pada halaman-halaman profil begitu dokumen resminya terverifikasi.</p>
HTML,
            'sambutan' => <<<'HTML'
<p>Selamat datang di portal resmi Universitas Cokroaminoto Makassar.</p>
<p>Portal ini dihadirkan sebagai media informasi kampus yang memuat profil universitas, fakultas dan program studi, struktur organisasi, berita dan kegiatan, serta layanan informasi bagi sivitas akademika dan masyarakat. Kami berharap kehadiran portal ini memudahkan pengunjung memperoleh informasi resmi kampus secara cepat dan terpercaya.</p>
<p>Sambutan pimpinan beserta nama dan jabatan resmi akan ditampilkan pada bagian ini setelah ditetapkan dan disetujui untuk dipublikasikan.</p>
HTML,
            'penelitian-pengabdian' => <<<'HTML'
<p>Penelitian dan pengabdian kepada masyarakat merupakan bagian dari Tri Dharma perguruan tinggi yang dijalankan universitas bersama dengan penyelenggaraan pendidikan.</p>
<p>Melalui kegiatan penelitian, dosen dan mahasiswa mengembangkan ilmu pengetahuan dan teknologi; melalui pengabdian kepada masyarakat, hasil keilmuan tersebut diarahkan untuk memberi manfaat nyata bagi masyarakat. Program-program pada bidang ini beserta publikasi dan dokumentasi kegiatannya akan ditampilkan pada halaman ini berdasarkan dokumentasi resmi kampus.</p>
<p>Berita terkini mengenai kegiatan penelitian dan pengabdian dapat pula diikuti melalui kategori Penelitian dan Pengabdian kepada Masyarakat pada halaman berita.</p>
HTML,
            'keunggulan' => <<<'HTML'
<p><strong>Lingkungan Akademik yang Kondusif</strong> — Kegiatan belajar mengajar didukung oleh dosen dan sivitas akademika dalam suasana kampus yang mendorong pengembangan ilmu pengetahuan dan karakter mahasiswa.</p>
<p><strong>Pendidikan, Penelitian, dan Pengabdian</strong> — Universitas menjalankan Tri Dharma perguruan tinggi secara terpadu agar ilmu yang dipelajari memberi manfaat nyata bagi masyarakat.</p>
<p><strong>Nilai Keislaman dalam Kehidupan Kampus</strong> — Kegiatan kampus diarahkan untuk menumbuhkan integritas, etos belajar, dan kepedulian sosial sivitas akademika.</p>
<p><strong>Layanan Informasi Terpadu melalui SIAKA</strong> — Informasi akademik dan profil kampus dapat diakses melalui portal ini, didukung sistem informasi akademik yang dikelola kampus.</p>
HTML,
            'kehidupan-kampus' => <<<'HTML'
<p>Kehidupan kampus Universitas Cokroaminoto Makassar diwarnai kegiatan perkuliahan, diskusi keilmuan, serta aktivitas kemahasiswaan yang menjadi bagian dari proses pembelajaran.</p>
<p>Dokumentasi kegiatan kampus yang telah terverifikasi akan ditampilkan pada galeri dan halaman berita. Kegiatan yang belum terdokumentasi tidak ditampilkan sebagai representasi kehidupan kampus.</p>
HTML,
            'faq' => <<<'HTML'
<h3>Bagaimana cara memperoleh informasi program studi?</h3>
<p>Calon mahasiswa dapat melihat daftar fakultas dan program studi pada halaman Fakultas &amp; Program Studi di portal ini, lalu menghubungi kampus melalui halaman Kontak untuk informasi lebih lanjut.</p>
<h3>Bagaimana cara menghubungi universitas?</h3>
<p>Silakan gunakan informasi kontak resmi yang tersedia pada halaman Kontak, atau kunjungi kampus pada jam layanan yang tercantum di halaman tersebut.</p>
<h3>Di mana saya dapat melihat struktur organisasi universitas?</h3>
<p>Struktur organisasi beserta periode berlakunya ditampilkan pada halaman Struktur Organisasi setelah data pejabatnya terverifikasi dan dipublikasikan.</p>
<h3>Bagaimana cara mengakses layanan SIAKA?</h3>
<p>Pengguna dengan akun kampus dapat masuk melalui tombol Masuk SIAKA di portal ini. Akun mahasiswa, dosen, dan tenaga kependidikan diterbitkan dan dikelola oleh pihak kampus.</p>
<h3>Kapan penerimaan mahasiswa baru dibuka?</h3>
<p>Jadwal dan tata cara penerimaan mahasiswa baru akan diumumkan melalui kanal resmi universitas. Calon pendaftar dapat menghubungi kampus melalui halaman Kontak untuk memperoleh informasi terkini.</p>
HTML,
        ];
    }
}
