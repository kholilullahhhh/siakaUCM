<?php

namespace Database\Seeders;

use App\Models\HeroSlide;
use App\Models\LandingPage;
use App\Models\LandingStat;
use App\Models\Menu;
use App\Models\NavigationItem;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Models\OrganizationPeriod;
use App\Models\OrganizationPosition;
use App\Models\Role;
use App\Models\Setting;
use App\Services\LandingCacheService;
use App\Services\SettingService;
use Illuminate\Database\Seeder;

class LandingPageSeeder extends Seeder
{
    public function run(): void
    {
        $parent = Menu::updateOrCreate(
            ['slug' => 'landing-page'],
            [
                'parent_id' => null,
                'name' => 'Landing Page Management',
                'icon' => 'ri-global-line',
                'path' => null,
                'order_no' => 12,
                'is_active' => true,
            ]
        );

        $menus = [
            ['slug' => 'landing-settings.index', 'name' => 'General Settings', 'icon' => 'ri-settings-3-line', 'path' => 'landing-settings', 'order_no' => 1],
            ['slug' => 'landing-hero-slides.index', 'name' => 'Hero & Slider', 'icon' => 'ri-slideshow-line', 'path' => 'landing-hero-slides', 'order_no' => 2],
            ['slug' => 'landing-pages.index', 'name' => 'Profil & Visi Misi', 'icon' => 'ri-book-open-line', 'path' => 'landing-pages', 'order_no' => 3],
            ['slug' => 'landing-stats.index', 'name' => 'Statistik Universitas', 'icon' => 'ri-bar-chart-line', 'path' => 'landing-stats', 'order_no' => 4],
            ['slug' => 'landing-faculties.index', 'name' => 'Fakultas', 'icon' => 'ri-building-2-line', 'path' => 'faculties', 'order_no' => 5],
            ['slug' => 'landing-study-programs.index', 'name' => 'Program Studi', 'icon' => 'ri-graduation-cap-line', 'path' => 'study-programs', 'order_no' => 6],
            ['slug' => 'organization-chart.index', 'name' => 'Struktur Organisasi', 'icon' => 'ri-node-tree', 'path' => 'organization-chart', 'order_no' => 7],
            ['slug' => 'organization-periods.index', 'name' => 'Periode Organisasi', 'icon' => 'ri-calendar-line', 'path' => 'organization-periods', 'order_no' => 8],
            ['slug' => 'organization-people.index', 'name' => 'Pejabat', 'icon' => 'ri-user-star-line', 'path' => 'organization-people', 'order_no' => 9],
            ['slug' => 'organization-positions.index', 'name' => 'Jabatan', 'icon' => 'ri-briefcase-line', 'path' => 'organization-positions', 'order_no' => 10],
            ['slug' => 'organization-appointments.index', 'name' => 'Penugasan', 'icon' => 'ri-user-follow-line', 'path' => 'organization-appointments', 'order_no' => 11],
            ['slug' => 'news-categories.index', 'name' => 'Kategori Berita', 'icon' => 'ri-folder-tag-line', 'path' => 'news-categories', 'order_no' => 12],
            ['slug' => 'news-articles.index', 'name' => 'Berita & Artikel', 'icon' => 'ri-newspaper-line', 'path' => 'news-articles', 'order_no' => 13],
            ['slug' => 'gallery-categories.index', 'name' => 'Kategori Galeri', 'icon' => 'ri-folder-image-line', 'path' => 'gallery-categories', 'order_no' => 14],
            ['slug' => 'gallery-items.index', 'name' => 'Galeri', 'icon' => 'ri-image-line', 'path' => 'gallery-items', 'order_no' => 15],
            ['slug' => 'campus-facilities.index', 'name' => 'Fasilitas Kampus', 'icon' => 'ri-building-line', 'path' => 'campus-facilities', 'order_no' => 16],
            ['slug' => 'navigation-items.index', 'name' => 'Navigation Menu', 'icon' => 'ri-menu-line', 'path' => 'navigation-items', 'order_no' => 17],
        ];

        $menuIds = [];

        foreach ($menus as $menuData) {
            $menu = Menu::updateOrCreate(
                ['slug' => $menuData['slug']],
                [
                    'parent_id' => $parent->id,
                    'name' => $menuData['name'],
                    'icon' => $menuData['icon'],
                    'path' => $menuData['path'],
                    'order_no' => $menuData['order_no'],
                    'is_active' => true,
                ]
            );

            $menuIds[$menuData['slug']] = $menu->id;
        }

        $full = ['can_create' => true, 'can_read' => true, 'can_update' => true, 'can_delete' => true];
        $read = ['can_create' => false, 'can_read' => true, 'can_update' => false, 'can_delete' => false];

        $allSlugs = array_keys($menuIds);
        $grants = [];

        foreach (['super-admin', 'admin', 'admin-akademik'] as $slug) {
            $grants[$slug] = array_fill_keys($allSlugs, $full);
        }

        $grants['pimpinan'] = array_fill_keys($allSlugs, $read);

        $readSlugs = [
            'landing-pages.index', 'landing-stats.index', 'landing-faculties.index', 'landing-study-programs.index',
            'organization-chart.index', 'news-articles.index', 'gallery-items.index', 'campus-facilities.index',
        ];

        $grants['admin-fakultas'] = collect($readSlugs)->mapWithKeys(fn ($slug) => [$slug => $read])->all();
        $grants['admin-prodi'] = $grants['admin-fakultas'];
        $grants['dosen'] = collect([
            'organization-chart.index', 'news-articles.index', 'gallery-items.index', 'campus-facilities.index',
        ])->mapWithKeys(fn ($slug) => [$slug => $read])->all();
        $grants['mahasiswa'] = $grants['dosen'];

        foreach ($grants as $roleSlug => $menuGrants) {
            $role = Role::where('slug', $roleSlug)->first();

            if (! $role) {
                continue;
            }

            $role->menus()->syncWithoutDetaching([
                $parent->id => [
                    'can_create' => collect($menuGrants)->contains(fn ($flags) => $flags['can_create']),
                    'can_read' => collect($menuGrants)->contains(fn ($flags) => $flags['can_read']),
                    'can_update' => collect($menuGrants)->contains(fn ($flags) => $flags['can_update']),
                    'can_delete' => collect($menuGrants)->contains(fn ($flags) => $flags['can_delete']),
                ],
            ]);

            foreach ($menuGrants as $slug => $flags) {
                $role->menus()->syncWithoutDetaching([$menuIds[$slug] => $flags]);
            }
        }

        $settings = [
            'landing.site_name' => 'Universitas Cokroaminoto Makassar:UCM',
            'landing.tagline' => 'Sistem Informasi Akademik',
            'landing.description' => 'Website profil resmi Universitas Cokroaminoto Makassar:UCM. Konten awal masih placeholder dan menunggu verifikasi data resmi.',
            'landing.contact_address' => 'Alamat belum terverifikasi',
            'landing.contact_phone' => 'Belum terverifikasi',
            'landing.contact_email' => 'Belum terverifikasi',
            'landing.contact_website' => null,
            'landing.maps_url' => null,
            'landing.contact_whatsapp' => null,
            'landing.social_facebook' => null,
            'landing.social_instagram' => null,
            'landing.social_youtube' => null,
            'landing.social_x' => null,
            'landing.social_linkedin' => null,
            'landing.footer_text' => 'Portal informasi resmi Universitas Cokroaminoto Makassar:UCM.',
            'landing.copyright_text' => '© '.date('Y').' Universitas Cokroaminoto Makassar:UCM. Seluruh hak cipta dilindungi.',
            'landing.seo_title' => 'Universitas Cokroaminoto Makassar:UCM',
            'landing.seo_description' => 'Website profil resmi Universitas Cokroaminoto Makassar:UCM.',
            'landing.og_image' => null,
            'landing.twitter_handle' => null,
            'landing.cache_version' => '1',
        ];

        foreach ($settings as $key => $value) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => 'landing', 'type' => 'text', 'label' => $key]
            );
        }

        app(SettingService::class)->clearCache();
        app(LandingCacheService::class)->bump();

        $this->seedPlaceholderContent();
    }

    protected function seedPlaceholderContent(): void
    {
        foreach ([
            'profil' => ['Profil Universitas', '<p>Konten profil placeholder. Silakan admin mengganti dengan profil resmi universitas yang telah diverifikasi.</p>'],
            'sejarah' => ['Sejarah Universitas', '<p>Konten sejarah placeholder. Silakan admin mengganti dengan sejarah resmi universitas yang telah diverifikasi.</p>'],
            'visi-misi' => ['Visi dan Misi', '<p><strong>Visi (placeholder):</strong> Belum terverifikasi.</p><p><strong>Misi (placeholder):</strong> Belum terverifikasi.</p>'],
        ] as $key => [$title, $content]) {
            LandingPage::firstOrCreate(
                ['page_key' => $key],
                [
                    'title' => $title,
                    'content' => $content,
                    'status' => 'published',
                    'published_at' => now(),
                ]
            );
        }

        HeroSlide::firstOrCreate(
            ['title' => 'Selamat Datang di Universitas Cokroaminoto Makassar:UCM'],
            [
                'subtitle' => 'Website profil resmi (placeholder)',
                'description' => 'Konten hero awal untuk pengujian tampilan. Silakan admin memperbarui dengan materi resmi universitas.',
                'button_label' => 'Profil Universitas',
                'button_url' => '/profil',
                'secondary_button_label' => 'Masuk SIAKA',
                'secondary_button_url' => '/login',
                'sort_order' => 1,
                'is_visible' => true,
                'status' => 'published',
            ]
        );

        foreach ([
            ['Mahasiswa', 'students', 'ri-user-line'],
            ['Dosen', 'lecturers', 'ri-user-voice-line'],
            ['Fakultas', 'faculties', 'ri-building-2-line'],
            ['Program Studi', 'study_programs', 'ri-book-open-line'],
        ] as $index => [$label, $key, $icon]) {
            LandingStat::firstOrCreate(
                ['auto_key' => $key, 'source_type' => 'auto'],
                [
                    'label' => $label,
                    'icon' => $icon,
                    'sort_order' => $index + 1,
                    'is_visible' => true,
                    'status' => 'published',
                ]
            );
        }

        $category = NewsCategory::firstOrCreate(
            ['slug' => 'pengumuman'],
            ['name' => 'Pengumuman', 'is_active' => true]
        );

        NewsArticle::firstOrCreate(
            ['slug' => 'selamat-datang-di-website-universitas'],
            [
                'news_category_id' => $category->id,
                'title' => 'Selamat Datang di Website Universitas',
                'excerpt' => 'Pengumuman placeholder untuk pengujian halaman berita publik.',
                'content' => '<p>Ini adalah konten placeholder. Admin dapat menggantinya dengan berita resmi universitas melalui CMS.</p>',
                'author_name' => 'Administrator (Placeholder)',
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        $navigation = [
            ['Beranda', 'landing.home', 1],
            ['Profil', 'landing.profile', 2],
            ['Fakultas & Prodi', 'landing.faculties.index', 3],
            ['Struktur Organisasi', 'landing.organization-chart', 4],
            ['Berita', 'landing.news.index', 5],
            ['Galeri', 'landing.gallery.index', 6],
            ['Kontak', 'landing.contact', 7],
        ];

        foreach ($navigation as [$label, $route, $order]) {
            NavigationItem::firstOrCreate(
                ['location' => 'header', 'label' => $label],
                [
                    'route_name' => $route,
                    'sort_order' => $order,
                    'is_visible' => true,
                    'status' => 'published',
                ]
            );
        }

        $period = OrganizationPeriod::firstOrCreate(
            ['name' => 'Struktur Organisasi (Placeholder)'],
            [
                'start_date' => now()->startOfYear()->toDateString(),
                'end_date' => null,
                'status' => 'published',
                'is_active' => true,
                'published_at' => now(),
            ]
        );

        $positions = [
            ['Rektor (Placeholder)', null, 0],
            ['Wakil Rektor Bidang Akademik (Placeholder)', 'Rektor (Placeholder)', 1],
            ['Wakil Rektor Bidang Umum dan Keuangan (Placeholder)', 'Rektor (Placeholder)', 2],
            ['Wakil Rektor Bidang Kemahasiswaan (Placeholder)', 'Rektor (Placeholder)', 3],
        ];

        $created = [];

        foreach ($positions as [$name, $parentName, $order]) {
            $position = OrganizationPosition::firstOrCreate(
                ['organization_period_id' => $period->id, 'position_name' => $name],
                [
                    'parent_id' => $parentName ? ($created[$parentName]?->id ?? null) : null,
                    'description' => 'Jabatan placeholder untuk pengujian bagan. Belum terverifikasi.',
                    'level' => $parentName ? 1 : 0,
                    'sort_order' => $order,
                    'is_visible' => true,
                    'status' => 'published',
                ]
            );

            $created[$name] = $position;
        }
    }
}
