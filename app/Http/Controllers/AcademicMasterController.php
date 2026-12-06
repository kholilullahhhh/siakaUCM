<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Services\BaseService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Throwable;

abstract class AcademicMasterController extends Controller
{
    public function __construct(
        protected BaseService $service
    ) {}

    abstract protected function routeName(): string;

    abstract protected function pageTitle(): string;

    abstract protected function pageDescription(): string;

    /**
     * @return array<int, array{label: string, field: string, type?: string, labels?: array<string, string>}>
     */
    abstract protected function columns(): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    abstract protected function fields(): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function filters(): array
    {
        return [];
    }

    public function index()
    {
        $filters = $this->filters();

        return view('pages.academic-master.index', [
            'title' => $this->pageTitle(),
            'description' => $this->pageDescription(),
            'route' => $this->routeName(),
            'columns' => $this->columns(),
            'data' => $this->indexData(),
            'filters' => $filters,
            'filterValues' => request()->only(array_keys($filters)),
        ]);
    }

    protected function indexData()
    {
        return $this->service->all();
    }

    public function create()
    {
        return $this->formView(null);
    }

    public function edit(int $id)
    {
        return $this->formView($this->service->find($id));
    }

    public function destroy(int $id)
    {
        try {
            $this->service->delete($id);

            if (request()->wantsJson()) {
                return ResponseHelper::success(null, $this->pageTitle().' berhasil dihapus.');
            }

            return redirect()->route($this->routeName().'.index')
                ->with('success', $this->pageTitle().' berhasil dihapus.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            if (request()->wantsJson()) {
                return ResponseHelper::error('Gagal menghapus data. Silakan coba lagi.');
            }

            return back()->with('error', 'Gagal menghapus data. Silakan coba lagi.');
        }
    }

    protected function formView(?object $data)
    {
        return view('pages.academic-master.form', [
            'title' => $this->pageTitle(),
            'description' => $this->pageDescription(),
            'route' => $this->routeName(),
            'fields' => $this->fields(),
            'data' => $data,
        ]);
    }

    protected function validatedData(FormRequest $request): array
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    protected function redirectAfterSave(string $message)
    {
        return redirect()->route($this->routeName().'.index')->with('success', $message);
    }
}
