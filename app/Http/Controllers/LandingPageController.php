<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesLandingMedia;
use App\Http\Controllers\Concerns\PublishesLandingContentActions;
use App\Http\Requests\LandingPageRequest;
use App\Models\LandingPage;
use App\Services\LandingPageService;
use Illuminate\Validation\ValidationException;

class LandingPageController extends AcademicMasterController
{
    use HandlesLandingMedia, PublishesLandingContentActions;

    public function __construct(protected LandingPageService $landingPageService)
    {
        parent::__construct($landingPageService);
    }

    protected function routeName(): string
    {
        return 'landing-pages';
    }

    protected function pageTitle(): string
    {
        return 'Profil Universitas';
    }

    protected function pageDescription(): string
    {
        return 'Kelola halaman profil, sejarah, dan visi-misi yang tampil di website publik.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kunci', 'field' => 'page_key', 'type' => 'code'],
            ['label' => 'Judul', 'field' => 'title'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => LandingPage::STATUSES],
            ['label' => 'Dipublikasi', 'field' => 'published_at', 'type' => 'date'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'page_key', 'label' => 'Kunci Halaman', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => ['profil' => 'Profil', 'sejarah' => 'Sejarah', 'visi-misi' => 'Visi & Misi', 'tentang' => 'Tentang Kami']],
            ['name' => 'title', 'label' => 'Judul', 'type' => 'text', 'col' => 4, 'required' => true],
            ['name' => 'subtitle', 'label' => 'Subjudul', 'type' => 'text', 'col' => 4],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 4, 'required' => true, 'options' => LandingPage::STATUSES],
            ['name' => 'image', 'label' => 'Gambar Utama', 'type' => 'file', 'col' => 4, 'accept' => 'image/*'],
            ['name' => 'og_image', 'label' => 'Gambar Open Graph', 'type' => 'file', 'col' => 4, 'accept' => 'image/*'],
            ['name' => 'content', 'label' => 'Isi Konten', 'type' => 'textarea', 'col' => 12, 'rows' => 10, 'class' => 'quill-editor'],
            ['name' => 'seo_title', 'label' => 'SEO Title', 'type' => 'text', 'col' => 6],
            ['name' => 'seo_description', 'label' => 'SEO Description', 'type' => 'textarea', 'col' => 6, 'rows' => 3],
        ];
    }

    public function store(LandingPageRequest $request)
    {
        $data = $this->applyUploadedImages($request->validated(), $request, null, [
            'image' => 'image_path',
            'og_image' => 'og_image_path',
        ]);

        try {
            $this->landingPageService->create($data, auth()->id());
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return $this->redirectAfterSave('Halaman landing berhasil ditambahkan.');
    }

    public function update(LandingPageRequest $request, int $id)
    {
        $page = $this->landingPageService->find($id);
        $data = $this->applyUploadedImages($request->validated(), $request, $page, [
            'image' => 'image_path',
            'og_image' => 'og_image_path',
        ]);

        try {
            $this->landingPageService->update($id, $data);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return $this->redirectAfterSave('Halaman landing berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $page = $this->landingPageService->find($id);
        $this->deleteLandingImage($page->image_path);
        $this->deleteLandingImage($page->og_image_path);

        return parent::destroy($id);
    }
}
