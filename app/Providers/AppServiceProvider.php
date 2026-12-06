<?php

namespace App\Providers;

use App\Helpers\ViewConfigHelper;
use App\Repositories\AcademicCalendarRepository;
use App\Repositories\AcademicLevelRepository;
use App\Repositories\AcademicYearRepository;
use App\Repositories\AnnouncementRepository;
use App\Repositories\AssessmentComponentRepository;
use App\Repositories\AttendanceRepository;
use App\Repositories\AttendanceSessionRepository;
use App\Repositories\BillingTypeRepository;
use App\Repositories\BuildingRepository;
use App\Repositories\CampusFacilityRepository;
use App\Repositories\ClassOfferingRepository;
use App\Repositories\ClassParticipantRepository;
use App\Repositories\ClassTypeRepository;
use App\Repositories\CourseGradeRepository;
use App\Repositories\CoursePrerequisiteRepository;
use App\Repositories\CourseRepository;
use App\Repositories\CurriculumCourseRepository;
use App\Repositories\CurriculumRepository;
use App\Repositories\DashboardRepository;
use App\Repositories\FacultyRepository;
use App\Repositories\GalleryCategoryRepository;
use App\Repositories\GalleryItemRepository;
use App\Repositories\GradeScaleRepository;
use App\Repositories\HeroSlideRepository;
use App\Repositories\LandingPageRepository;
use App\Repositories\LandingStatRepository;
use App\Repositories\LecturerRepository;
use App\Repositories\MenuRepository;
use App\Repositories\NavigationItemRepository;
use App\Repositories\NewsArticleRepository;
use App\Repositories\NewsCategoryRepository;
use App\Repositories\OrganizationAppointmentRepository;
use App\Repositories\OrganizationPeriodRepository;
use App\Repositories\OrganizationPersonRepository;
use App\Repositories\OrganizationPositionRepository;
use App\Repositories\PaymentRecordRepository;
use App\Repositories\ProductsRepository;
use App\Repositories\RoleRepository;
use App\Repositories\RoomRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\SemesterRepository;
use App\Repositories\SemesterResultRepository;
use App\Repositories\StudentAcademicAdvisorRepository;
use App\Repositories\StudentAcademicHistoryRepository;
use App\Repositories\StudentAssessmentRepository;
use App\Repositories\StudentBillRepository;
use App\Repositories\StudentRegistrationRepository;
use App\Repositories\StudentRepository;
use App\Repositories\StudyPlanCardRepository;
use App\Repositories\StudyPlanDetailRepository;
use App\Repositories\StudyPlanHistoryRepository;
use App\Repositories\StudyProgramRepository;
use App\Repositories\TeachingAssignmentRepository;
use App\Repositories\TranscriptSnapshotRepository;
use App\Repositories\UserRepository;
use App\Services\SettingService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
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
            UserRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\RoleRepository::class,
            RoleRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\MenuRepository::class,
            MenuRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\ProductsRepository::class,
            ProductsRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\AcademicLevelRepository::class,
            AcademicLevelRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\FacultyRepository::class,
            FacultyRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\StudyProgramRepository::class,
            StudyProgramRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\AcademicYearRepository::class,
            AcademicYearRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\SemesterRepository::class,
            SemesterRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\AcademicCalendarRepository::class,
            AcademicCalendarRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\BuildingRepository::class,
            BuildingRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\RoomRepository::class,
            RoomRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\ClassTypeRepository::class,
            ClassTypeRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\CurriculumRepository::class,
            CurriculumRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\CourseRepository::class,
            CourseRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\LecturerRepository::class,
            LecturerRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\StudentRepository::class,
            StudentRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\CurriculumCourseRepository::class,
            CurriculumCourseRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\CoursePrerequisiteRepository::class,
            CoursePrerequisiteRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\StudentAcademicHistoryRepository::class,
            StudentAcademicHistoryRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\StudentAcademicAdvisorRepository::class,
            StudentAcademicAdvisorRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\ClassOfferingRepository::class,
            ClassOfferingRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\TeachingAssignmentRepository::class,
            TeachingAssignmentRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\ScheduleRepository::class,
            ScheduleRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\ClassParticipantRepository::class,
            ClassParticipantRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\StudentRegistrationRepository::class,
            StudentRegistrationRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\StudyPlanCardRepository::class,
            StudyPlanCardRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\StudyPlanDetailRepository::class,
            StudyPlanDetailRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\StudyPlanHistoryRepository::class,
            StudyPlanHistoryRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\AttendanceSessionRepository::class,
            AttendanceSessionRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\AttendanceRepository::class,
            AttendanceRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\GradeScaleRepository::class,
            GradeScaleRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\AssessmentComponentRepository::class,
            AssessmentComponentRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\StudentAssessmentRepository::class,
            StudentAssessmentRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\CourseGradeRepository::class,
            CourseGradeRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\SemesterResultRepository::class,
            SemesterResultRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\TranscriptSnapshotRepository::class,
            TranscriptSnapshotRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\BillingTypeRepository::class,
            BillingTypeRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\StudentBillRepository::class,
            StudentBillRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\PaymentRecordRepository::class,
            PaymentRecordRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\AnnouncementRepository::class,
            AnnouncementRepository::class
        );
        $this->app->bind(
            \App\Contracts\Repositories\DashboardRepository::class,
            DashboardRepository::class
        );
        $this->app->bind(\App\Contracts\Repositories\LandingPageRepository::class, LandingPageRepository::class);
        $this->app->bind(\App\Contracts\Repositories\HeroSlideRepository::class, HeroSlideRepository::class);
        $this->app->bind(\App\Contracts\Repositories\LandingStatRepository::class, LandingStatRepository::class);
        $this->app->bind(\App\Contracts\Repositories\NewsCategoryRepository::class, NewsCategoryRepository::class);
        $this->app->bind(\App\Contracts\Repositories\NewsArticleRepository::class, NewsArticleRepository::class);
        $this->app->bind(\App\Contracts\Repositories\GalleryCategoryRepository::class, GalleryCategoryRepository::class);
        $this->app->bind(\App\Contracts\Repositories\GalleryItemRepository::class, GalleryItemRepository::class);
        $this->app->bind(\App\Contracts\Repositories\CampusFacilityRepository::class, CampusFacilityRepository::class);
        $this->app->bind(\App\Contracts\Repositories\NavigationItemRepository::class, NavigationItemRepository::class);
        $this->app->bind(\App\Contracts\Repositories\OrganizationPeriodRepository::class, OrganizationPeriodRepository::class);
        $this->app->bind(\App\Contracts\Repositories\OrganizationPersonRepository::class, OrganizationPersonRepository::class);
        $this->app->bind(\App\Contracts\Repositories\OrganizationPositionRepository::class, OrganizationPositionRepository::class);
        $this->app->bind(\App\Contracts\Repositories\OrganizationAppointmentRepository::class, OrganizationAppointmentRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Define Gates for authorization
        Gate::before(function ($user, $ability) {
            if ($user->role && $user->role->slug === 'super-admin') {
                return true;
            }
        });

        Gate::define('access', function ($user, $slug, $action) {
            return $user->hasPermission($slug, $action);
        });

        // Use Bootstrap 5 for pagination
        Paginator::useBootstrapFive();

        // Create Helper alias for ViewConfigHelper
        if (! class_exists('Helper')) {
            class_alias(ViewConfigHelper::class, 'Helper');
        }

        // Blade directive for settings
        Blade::directive('setting', function ($expression) {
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
        $settingService = app(SettingService::class);

        config([
            'variables' => [
                'templateName' => $settingService->get('app_name', 'Universitas Cokroaminoto Makassar:UCM'),
                'templateDescription' => $settingService->get('app_description', 'Sistem Informasi Akademik (SIAKA) Universitas Cokroaminoto Makassar:UCM'),
                'templateKeyword' => $settingService->get('app_keywords', 'laravel, dashboard'),
                'templateLogo' => $settingService->get('app_logo'),
                'templateFavicon' => $settingService->get('app_favicon'),
                'templateVersion' => '1.0.0',
                'templateFree' => false,
                'templatePrefix' => '',
                'templateSuffix' => '',
                'templateDomain' => 'localhost',
                'templateAuthor' => 'Universitas Cokroaminoto Makassar:UCM',
                'templateAuthorUrl' => '#',
                'creatorName' => 'Universitas Cokroaminoto Makassar:UCM',
                'creatorUrl' => '#',
                'documentation' => 'https://demos.pixinvent.com/materialize-html-admin-template/documentation/',
                'contactEmail' => $settingService->get('contact_email'),
                'contactPhone' => $settingService->get('contact_phone'),
                'socialInstagram' => $settingService->get('social_instagram'),
            ],
        ]);
    }
}
