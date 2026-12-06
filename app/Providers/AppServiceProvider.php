<?php

namespace App\Providers;

use App\Helpers\ViewConfigHelper;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Repository bindings (contract => concrete)
        $this->app->bind(
            \App\Contracts\Repositories\UserRepository::class,
            \App\Repositories\UserRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\RoleRepository::class,
            \App\Repositories\RoleRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\MenuRepository::class,
            \App\Repositories\MenuRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\ProductsRepository::class,
            \App\Repositories\ProductsRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\AcademicLevelRepository::class,
            \App\Repositories\AcademicLevelRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\FacultyRepository::class,
            \App\Repositories\FacultyRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\StudyProgramRepository::class,
            \App\Repositories\StudyProgramRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\AcademicYearRepository::class,
            \App\Repositories\AcademicYearRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\SemesterRepository::class,
            \App\Repositories\SemesterRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\AcademicCalendarRepository::class,
            \App\Repositories\AcademicCalendarRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\BuildingRepository::class,
            \App\Repositories\BuildingRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\RoomRepository::class,
            \App\Repositories\RoomRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\ClassTypeRepository::class,
            \App\Repositories\ClassTypeRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Define Gates for authorization
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            if ($user->role && $user->role->slug === 'super-admin') {
                return true;
            }
        });

        \Illuminate\Support\Facades\Gate::define('access', function ($user, $slug, $action) {
            return $user->hasPermission($slug, $action);
        });

        // Use Bootstrap 5 for pagination
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        // Create Helper alias for ViewConfigHelper
        if (! class_exists('Helper')) {
            class_alias(ViewConfigHelper::class, 'Helper');
        }

        // Blade directive for settings
        \Illuminate\Support\Facades\Blade::directive('setting', function ($expression) {
            return "<?php echo get_setting($expression); ?>";
        });

        // Share menu data with all views
        View::composer('*', function ($view) {
            $menus = collect();

            // Only authenticated users get a sidebar; guests see none.
            $role = auth()->check() ? auth()->user()->role : null;

            if ($role) {
                $menus = $role->menus()
                    ->whereNull('parent_id')
                    ->wherePivot('can_read', true)
                    ->with(['children' => function ($q) use ($role) {
                        $q->whereHas('roles', function ($rq) use ($role) {
                            $rq->where('roles.id', $role->id)->where('can_read', true);
                        })->orderBy('order_no');
                    }])
                    ->orderBy('order_no')
                    ->get();
            }

            $view->with('menuData', [$menus]);
            $view->with('menuHorizontal', [[]]); // Placeholder
        });

        // Share template variables config from Database or defaults
        $settingService = app(\App\Services\SettingService::class);

        config([
            'variables' => [
                'templateName' => $settingService->get('app_name', 'Base Laravel'),
                'templateDescription' => $settingService->get('app_description', 'Base project builder'),
                'templateKeyword' => $settingService->get('app_keywords', 'laravel, dashboard'),
                'templateLogo' => $settingService->get('app_logo'),
                'templateFavicon' => $settingService->get('app_favicon'),
                'templateVersion' => '1.0.0',
                'templateFree' => false,
                'templatePrefix' => '',
                'templateSuffix' => '',
                'templateDomain' => 'localhost',
                'templateAuthor' => 'Ooka Pratama',
                'templateAuthorUrl' => '#',
                'creatorName' => 'Ooka Pratama',
                'creatorUrl' => '#',
                'documentation' => 'https://demos.pixinvent.com/materialize-html-admin-template/documentation/',
                'contactEmail' => $settingService->get('contact_email'),
                'contactPhone' => $settingService->get('contact_phone'),
                'socialInstagram' => $settingService->get('social_instagram'),
            ],
        ]);
    }
}
