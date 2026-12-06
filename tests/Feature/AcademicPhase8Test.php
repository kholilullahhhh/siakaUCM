<?php

use App\Models\ActivityLog;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

function phase8User(string $slug): User
{
    $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst(str_replace('-', ' ', $slug))]);

    return User::factory()->create(['role_id' => $role->id]);
}

test('impersonate requires POST super admin and cannot target another super admin', function () {
    $superAdmin = phase8User('super-admin');
    $otherSuperAdmin = phase8User('super-admin');
    $admin = phase8User('admin');
    $target = phase8User('user');

    $this->actingAs($superAdmin)
        ->get(route('impersonate.start', $target))
        ->assertStatus(405);

    $this->actingAs($admin)
        ->post(route('impersonate.start', $target))
        ->assertForbidden();

    $this->actingAs($superAdmin)
        ->post(route('impersonate.start', $otherSuperAdmin))
        ->assertRedirect();

    expect(auth()->id())->toBe($superAdmin->id);

    $this->actingAs($superAdmin)
        ->post(route('impersonate.start', $target))
        ->assertRedirect(route('dashboard'));

    expect(auth()->id())->toBe($target->id);

    $this->actingAs($target)
        ->post(route('impersonate.stop'))
        ->assertRedirect(route('user.index'));

    expect(auth()->id())->toBe($superAdmin->id);
});

test('login endpoint is throttled after ten attempts', function () {
    $user = phase8User('user');

    for ($i = 0; $i < 10; $i++) {
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirect();
    }

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertStatus(429);
});

test('database backup command creates a sqlite backup in the configured private path', function () {
    $directory = sys_get_temp_dir().'/siaka-phase8-'.uniqid();
    File::ensureDirectoryExists($directory);
    $databaseFile = $directory.'/source.sqlite';
    File::put($databaseFile, 'sqlite-test-content');

    Config::set('database.connections.sqlite.database', $databaseFile);
    Config::set('siaka.backup_path', $directory.'/backups');
    Config::set('siaka.backup_retention', 2);

    $this->artisan('siaka:backup-database')->assertSuccessful();

    $files = File::glob($directory.'/backups/siaka-backup-*.sqlite');
    expect($files)->toHaveCount(1)
        ->and(File::get($files[0]))->toBe('sqlite-test-content');

    File::deleteDirectory($directory);
});

test('system backup downloads a sqlite backup for authorized super admin', function () {
    $menu = Menu::firstOrCreate(['slug' => 'system.health'], [
        'name' => 'System Health',
        'path' => '/system/health',
        'order_no' => 99,
    ]);
    $superAdmin = phase8User('super-admin');
    $superAdmin->role->menus()->syncWithoutDetaching([
        $menu->id => ['can_create' => true, 'can_read' => true, 'can_update' => true, 'can_delete' => true],
    ]);

    $directory = sys_get_temp_dir().'/siaka-phase8-web-'.uniqid();
    File::ensureDirectoryExists($directory);
    $databaseFile = $directory.'/source.sqlite';
    File::put($databaseFile, 'web-backup-content');

    Config::set('database.connections.sqlite.database', $databaseFile);
    Config::set('siaka.backup_path', $directory.'/backups');

    $this->actingAs($superAdmin)
        ->get(route('system.backup'))
        ->assertOk()
        ->assertDownload();

    File::deleteDirectory($directory);
});

test('activity log archive is dry-run by default and archives only expired logs when executed', function () {
    Storage::fake('local');

    $old = ActivityLog::forceCreate([
        'action' => 'created',
        'description' => 'old log',
        'created_at' => now()->subDays(731),
        'updated_at' => now()->subDays(731),
    ]);
    $new = ActivityLog::forceCreate([
        'action' => 'created',
        'description' => 'new log',
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);

    $this->artisan('siaka:archive-activity-logs', ['--days' => 730])->assertSuccessful();
    expect(ActivityLog::whereKey($old->id)->exists())->toBeTrue();

    $this->artisan('siaka:archive-activity-logs', ['--days' => 730, '--execute' => true])->assertSuccessful();

    expect(ActivityLog::whereKey($old->id)->exists())->toBeFalse()
        ->and(ActivityLog::whereKey($new->id)->exists())->toBeTrue();

    $archiveFiles = Storage::disk('local')->files('activity-archives');
    expect($archiveFiles)->toHaveCount(1)
        ->and(Storage::disk('local')->get($archiveFiles[0]))->toContain('old log');
});

test('phase 8 scheduled tasks are registered', function () {
    $output = Artisan::call('schedule:list');
    $scheduleOutput = Artisan::output();

    expect($output)->toBe(0)
        ->and($scheduleOutput)->toContain('siaka:backup-database')
        ->and($scheduleOutput)->toContain('siaka:archive-activity-logs');
});
