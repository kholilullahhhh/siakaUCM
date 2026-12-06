<?php

namespace App\Http\Controllers;

use App\Services\LandingCacheService;
use App\Services\SettingService;
use Illuminate\Http\Request;

class LandingSettingController extends Controller
{
    public const GROUPS = [
        'general' => 'Umum',
        'contact' => 'Kontak',
        'social' => 'Sosial Media',
        'footer' => 'Footer',
        'seo' => 'SEO',
    ];

    public const FIELDS = [
        'general' => [
            'landing.site_name' => ['label' => 'Nama Situs', 'type' => 'text'],
            'landing.tagline' => ['label' => 'Tagline', 'type' => 'text'],
            'landing.description' => ['label' => 'Deskripsi Singkat', 'type' => 'textarea'],
        ],
        'contact' => [
            'landing.contact_address' => ['label' => 'Alamat', 'type' => 'textarea'],
            'landing.contact_phone' => ['label' => 'Telepon', 'type' => 'text'],
            'landing.contact_email' => ['label' => 'Email', 'type' => 'email'],
            'landing.contact_website' => ['label' => 'Website', 'type' => 'url'],
            'landing.maps_url' => ['label' => 'URL Google Maps', 'type' => 'url'],
            'landing.contact_whatsapp' => ['label' => 'WhatsApp (format internasional, contoh 62812…)', 'type' => 'text'],
        ],
        'social' => [
            'landing.social_facebook' => ['label' => 'Facebook', 'type' => 'url'],
            'landing.social_instagram' => ['label' => 'Instagram', 'type' => 'url'],
            'landing.social_youtube' => ['label' => 'YouTube', 'type' => 'url'],
            'landing.social_x' => ['label' => 'X (Twitter)', 'type' => 'url'],
            'landing.social_linkedin' => ['label' => 'LinkedIn', 'type' => 'url'],
        ],
        'footer' => [
            'landing.footer_text' => ['label' => 'Teks Footer', 'type' => 'textarea'],
            'landing.copyright_text' => ['label' => 'Teks Hak Cipta', 'type' => 'text'],
        ],
        'seo' => [
            'landing.seo_title' => ['label' => 'SEO Title Default', 'type' => 'text'],
            'landing.seo_description' => ['label' => 'SEO Description Default', 'type' => 'textarea'],
            'landing.og_image' => ['label' => 'Gambar Open Graph (path)', 'type' => 'text'],
            'landing.twitter_handle' => ['label' => 'Twitter Handle', 'type' => 'text'],
        ],
    ];

    public function __construct(
        protected SettingService $settingService,
        protected LandingCacheService $cacheService
    ) {}

    public function index(Request $request)
    {
        $group = $request->query('group', 'general');

        if (! array_key_exists($group, self::GROUPS)) {
            $group = 'general';
        }

        return view('pages.operations.landing-settings-form', [
            'title' => 'Landing Page Settings',
            'group' => $group,
            'groups' => self::GROUPS,
            'fields' => self::FIELDS[$group],
        ]);
    }

    public function update(Request $request)
    {
        $group = $request->input('group', 'general');

        if (! array_key_exists($group, self::GROUPS)) {
            abort(404);
        }

        $rules = [];

        foreach (self::FIELDS[$group] as $key => $field) {
            $rules[$key] = match ($field['type']) {
                'email' => ['nullable', 'email', 'max:255'],
                'url' => ['nullable', 'url', 'max:255'],
                'textarea' => ['nullable', 'string'],
                default => ['nullable', 'string', 'max:255'],
            };
        }

        $validated = $request->validate($rules);

        foreach (array_keys(self::FIELDS[$group]) as $key) {
            $validated[$key] = $validated[$key] ?? null;
        }

        $this->settingService->updateMany($validated);
        $this->cacheService->bump();

        return redirect()->route('landing-settings.index', ['group' => $group])
            ->with('success', 'Pengaturan landing page berhasil disimpan.');
    }
}
