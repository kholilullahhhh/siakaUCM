<?php

use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Create a role with the given menu permissions.
 *
 * @param  array<string, array{read?: bool, create?: bool, update?: bool, delete?: bool}>  $permissions
 */
function rbacRoleWithPermissions(string $slug, array $permissions): Role
{
    $role = Role::firstOrCreate(
        ['slug' => $slug],
        ['name' => ucfirst(str_replace('-', ' ', $slug))]
    );

    foreach ($permissions as $menuSlug => $abilities) {
        $menu = Menu::firstOrCreate(
            ['slug' => $menuSlug],
            [
                'name' => 'Menu '.$menuSlug,
                'path' => '/'.str_replace('.', '/', $menuSlug),
                'order_no' => 99,
            ]
        );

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

test('activity log is forbidden without explicit permission', function () {
    $role = Role::firstOrCreate(['slug' => 'no-access'], ['name' => 'No Access']);
    $user = User::factory()->create(['role_id' => $role->id]);

    $this->actingAs($user)->get(route('activity-log.index'))->assertForbidden();
    $this->actingAs($user)->get(route('activity-log.data'))->assertForbidden();
    $this->actingAs($user)->get(route('activity-log.statistics'))->assertForbidden();
});

test('activity log read permission allows index and data endpoints', function () {
    $role = rbacRoleWithPermissions('auditor', [
        'activity-log.index' => ['read' => true],
    ]);
    $user = User::factory()->create(['role_id' => $role->id]);

    $this->actingAs($user)->get(route('activity-log.index'))->assertOk();
    $this->actingAs($user)->get(route('activity-log.data'))->assertOk();
    $this->actingAs($user)->get(route('activity-log.statistics'))->assertOk();
});

test('explicit middleware action overrides the route suffix mapping', function () {
    Route::middleware(['web', 'auth', 'check.permission:activity-log.index,update'])
        ->get('/_rbac/explicit-update', fn () => response('ok'));

    $readOnlyRole = rbacRoleWithPermissions('rbac-read-only', [
        'activity-log.index' => ['read' => true],
    ]);
    $readOnlyUser = User::factory()->create(['role_id' => $readOnlyRole->id]);

    $this->actingAs($readOnlyUser)
        ->get('/_rbac/explicit-update')
        ->assertForbidden();

    $editorRole = rbacRoleWithPermissions('rbac-editor', [
        'activity-log.index' => ['read' => true, 'update' => true],
    ]);
    $editor = User::factory()->create(['role_id' => $editorRole->id]);

    $this->actingAs($editor)
        ->get('/_rbac/explicit-update')
        ->assertOk();
});

test('role menu grants are unique per role and menu', function () {
    $role = Role::create(['name' => 'Unique Tester', 'slug' => 'unique-tester']);
    $menu = Menu::create([
        'name' => 'Unique Menu',
        'slug' => 'unique-menu',
        'path' => '/unique-menu',
        'order_no' => 1,
    ]);

    DB::table('role_menu')->insert([
        'role_id' => $role->id,
        'menu_id' => $menu->id,
        'can_read' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => DB::table('role_menu')->insert([
        'role_id' => $role->id,
        'menu_id' => $menu->id,
        'can_read' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
