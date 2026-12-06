# AGENTS.md

## Commands
- Setup: `composer setup` (installs PHP/Node deps, creates `.env`, key, migrate, builds assets).
- Dev (all-in-one): `composer dev` (serves app, queue listener, pail logs, Vite via `concurrently`).
- Build assets: `npm run build` (Vite). Dev assets: `npm run dev`.
- Tests: `composer test` (runs `php artisan config:clear` then `php artisan test`) or `php artisan test`.
- Single test file: `php artisan test tests/Feature/ProductDeleteTest.php`.
- Filter by name: `php artisan test --filter=test_name`.
- Formatting (Pint installed, no repo config): `vendor\bin\pint` (or `--test` to check).

## Architecture (Service-Repository)
- Flow: Controller -> Service -> Repository -> Model. Keep controllers thin; business logic in Services, DB queries in Repositories.
- Contracts: `app/Contracts/Repositories/*Repository.php` (no `Interface` suffix) extend `App\Contracts\Repositories\Repository`. Concretes: `app/Repositories/*Repository.php` extend `BaseRepository`.
- Bind every contract in `App\Providers\AppServiceProvider::register()` (`$this->app->bind(Contract::class, Concrete::class)`). Missing binding breaks DI.
- Requests extend `App\Http\Requests\BaseRequest`; API/web validation goes in FormRequest classes.
- Representative end-to-end example: `Products` (`app/Models/Products.php`, `ProductsController/Service/Repository/Request`, `resources/views/pages/products/`, routes in `routes/web.php`).

## Scaffolding (`php artisan make:feature`)
- `php artisan make:feature Name` or `php artisan make:feature Admin/Name` generates model, migration, contract, repository, service, controller, request, and CRUD views; auto-registers the repo binding and a resource route.
- After generation you must still: fill migration + `$fillable`/casts, adjust controller/service logic, replace stubbed `name`-only views/validation to real fields, add a `menus` row + `role_menu` permissions (see `database/seeders/RoleAndMenuSeeder.php`), then run migrations/seed as needed. The generated view/label text is Indonesian and assumes a `name` column.

## Routing, Auth, Permissions
- Web routes live in `routes/web.php`; most app routes are inside `Route::middleware(['auth'])->group(...)`. API routes in `routes/api.php` (`/api/*`), JSON responses.
- Permission middleware: `check.permission:{menu-slug}` (alias in `bootstrap/app.php`). It maps route action to `can_read/create/update/delete`; unknown actions fail closed (403). Some route names are explicitly mapped (e.g. `products.export.*`, `products.import.excel`, `settings.clear-cache`, `system.health/backup`) in `app/Http/Middleware/CheckPermission.php`.
- Menu slug passed to middleware must match `menus.slug` and the seeded menu/permission model (`Role::menus()` pivot `can_*`). `super-admin` bypasses via `Gate::before` and `User::hasPermission()`.
- Sidebar menus are shared globally from `AppServiceProvider` (only active, readable menus for the current role). Add menu seed entries when adding a protected module.

## Conventions / Gotchas
- Models that need audit trail use `App\Traits\LogsActivity`; it logs created/updated/deleted with old/new values (excludes password/remember_token/timestamps by default). Configure with `$logAttributes` / `$logExcept`.
- Web mutation responses generally redirect with `->with('success'| 'error', ...)`. Delete endpoints that support AJAX should return `App\Helpers\ResponseHelper::success(...)` when JSON is expected (see `ProductsController::destroy`).
- `UserService` intentionally uppercases `name` on store/update and drops empty password on update; keep this behavior consistent with tests.
- File uploads use `App\Services\FileUploadService` (stores file, creates `Media`, supports Intervention Image resize/crop). `Products` stores cover as a path and deletes the matching `Media` record on destroy.
- Settings: `App\Services\SettingService` caches forever under `app_settings`; use `get_setting()` / `@setting()` / service methods. `clearCache()` after updates (service already does in `updateMany()`).
- Global helpers are autoloaded from `app/Helpers` via `composer.json` (`files`): `SettingHelper.php`, `ViewConfigHelper.php`.

## Testing
- Pest is configured (`tests/Pest.php`): Feature tests use `Tests\TestCase` + `RefreshDatabase`. Unit tests do not get RefreshDatabase by default.
- `phpunit.xml` sets `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, and array drivers for cache/session/queue/mail; tests assume this isolated environment.
- For permission-protected routes, tests commonly create a `super-admin` role/user (Gate bypass) or seed the needed role/menu permission rows; follow existing tests under `tests/Feature/`.
- Favor Arrange-Act-Assert; use factories/`firstOrCreate` for master data when appropriate to avoid unique collisions.

## Related Docs / Sources of Truth
- `README.md`, `DEVELOPMENT_GUIDE.md`, `FEATURES_GUIDE.md`, `ACTIVITY_LOG_GUIDE.md` contain project-specific patterns; when they conflict with code/config, trust code/config/migrations.
- Route/middleware/DI truth: `routes/web.php`, `bootstrap/app.php`, `app/Http/Middleware/CheckPermission.php`, `app/Providers/AppServiceProvider.php`.
- Schema/seed truth: `database/migrations/*`, `database/seeders/RoleAndMenuSeeder.php`.
