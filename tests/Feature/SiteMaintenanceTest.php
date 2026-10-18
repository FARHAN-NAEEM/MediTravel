<?php

namespace Tests\Feature;

use App\Filament\Pages\Maintenance;
use App\Models\Setting;
use App\Models\User;
use App\Services\SiteMaintenance;
use App\Support\AdminAccess;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SiteMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_default_is_off_and_public_site_remains_available(): void
    {
        $this->assertFalse(app(SiteMaintenance::class)->state()['enabled']);
        $this->get('/')->assertOk();
        $this->get('/agent/login')->assertOk();
    }

    public function test_owner_can_toggle_with_confirmation_and_changes_are_audited(): void
    {
        $owner = $this->user(true);
        $this->actingAs($owner)->withSession(['admin_session_version' => $owner->session_version]);
        $this->get('/admin/maintenance')->assertOk()->assertSee('সাইট মেইনটেন্যান্স');
        $page = Livewire::test(Maintenance::class)
            ->callAction('changeState', data: [
                'enabled' => true, 'message' => 'Scheduled maintenance.', 'reason' => 'Deploying a reviewed update.',
            ])->assertHasNoActionErrors()->assertSee('মেইনটেন্যান্স অন');
        $this->assertTrue(app(SiteMaintenance::class)->state()['enabled']);
        $this->get('/')->assertStatus(503)->assertSee('Scheduled maintenance.');
        $this->assertDatabaseHas('admin_activity_logs', ['actor_id' => $owner->id, 'action' => 'site_maintenance_updated']);

        $page->callAction('changeState', data: [
            'enabled' => false, 'message' => 'Scheduled maintenance.', 'reason' => 'Checks completed.',
        ])->assertHasNoActionErrors()->assertSee('ওয়েবসাইট চালু');
        $this->get('/')->assertOk();
        $this->get('/agent/login')->assertOk();
    }

    public function test_guests_staff_and_expired_sessions_cannot_change_the_switch(): void
    {
        $this->get('/admin/maintenance')->assertRedirect('/admin/login');
        $staff = $this->user(false);
        $this->actingAs($staff)->withSession(['admin_session_version' => $staff->session_version]);
        $this->assertFalse(Maintenance::canAccess());
        $this->get('/admin/maintenance')->assertForbidden();
        Livewire::test(Maintenance::class)->assertForbidden();

        $owner = $this->user(true);
        $this->actingAs($owner)->withSession(['admin_session_version' => -1]);
        Livewire::test(Maintenance::class)->mountAction('changeState')->setActionData([
            'enabled' => true, 'message' => 'Not allowed.', 'reason' => 'Expired session.',
        ])->call('callMountedAction')->assertForbidden();
        $this->assertFalse(app(SiteMaintenance::class)->state()['enabled']);
    }

    public function test_service_rejects_staff_even_if_they_have_settings_permission(): void
    {
        $staff = $this->user(false);
        $staff->givePermissionTo(Permission::findOrCreate(AdminAccess::MANAGE_SITE_SETTINGS_PERMISSION));
        $this->expectException(HttpException::class);
        app(SiteMaintenance::class)->update($staff, ['enabled' => true, 'message' => 'Test', 'reason' => 'Test']);
    }

    public function test_all_public_agent_and_unknown_routes_and_mutations_are_blocked(): void
    {
        $this->enable();
        foreach (['/', '/hospitals', '/doctors/missing', '/search?q=test', '/sitemap.xml', '/robots.txt',
            '/agent/login', '/agent', '/agent/password/reset', '/refer/unknown', '/operations/referrals',
            '/does-not-exist', '/administrator', '/livewire/upload-file', '/api/anything'] as $path) {
            $response = $this->get($path)->assertStatus(503)->assertSee('Maintenance in progress')
                ->assertHeader('Retry-After', '600')->assertHeader('X-Frame-Options', 'DENY');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $response->assertDontSee('<form', false)->assertDontSee('<nav', false);
        }
        foreach (['/inquiries', '/compare', '/cost-estimator', '/track', '/agent/login',
            '/agent/referrals', '/refer/unknown', '/operations/referrals/agents', '/up'] as $path) {
            $this->post($path, ['name' => 'Must not reach controller'])->assertStatus(503);
        }
        $this->assertDatabaseCount('inquiries', 0);
        $this->assertDatabaseCount('referral_cases', 0);
        $this->postJson('/inquiries', [])->assertStatus(503)->assertJson(['maintenance' => true]);
        $this->put('/hospitals/test', [])->assertStatus(503);
        $this->delete('/hospitals/test')->assertStatus(503);
    }

    public function test_existing_admin_session_has_no_public_bypass_but_recovery_and_health_work(): void
    {
        $owner = $this->user(true);
        $this->enable();
        $this->get('/admin/login')->assertOk();
        $this->get('/admin/password-reset/request')->assertOk();
        $this->get('/up')->assertOk();
        $this->head('/up')->assertOk();
        $this->get(config('app.debug') ? '/livewire/livewire.js' : '/livewire/livewire.min.js')->assertOk();
        $this->actingAs($owner)->withSession(['admin_session_version' => $owner->session_version]);
        $this->get('/admin/maintenance')->assertOk();
        $this->get('/hospitals')->assertStatus(503);
    }

    public function test_blocking_happens_before_csrf_and_controller_side_effects(): void
    {
        $this->enable();
        $this->app['env'] = 'production';
        config(['app.url' => 'https://localhost']);
        Route::post('/maintenance-write-probe', function () {
            $this->fail('Paused request reached a controller.');
        })->middleware('web');
        $this->post('https://localhost/maintenance-write-probe')->assertStatus(503);
    }

    public function test_public_or_mixed_livewire_components_cannot_bypass_maintenance(): void
    {
        $this->enable();
        foreach ([[], [['snapshot' => 'bad json']], [['snapshot' => json_encode(['memo' => ['path' => 'doctors']])]],
            [['snapshot' => json_encode(['memo' => ['path' => 'admin/login']])],
                ['snapshot' => json_encode(['memo' => ['path' => 'contact']])]]] as $components) {
            $this->postJson('/livewire/update', ['components' => $components])->assertStatus(503);
        }
    }

    public function test_real_livewire_admin_login_and_owner_recovery_work_while_paused(): void
    {
        $owner = $this->user(true);
        $this->enable();
        $snapshot = $this->snapshot($this->get('/admin/login')->assertOk()->getContent(), 'login');
        $this->withHeader('X-Livewire', 'true');
        $this->postJson('/livewire/update', ['components' => [[
            'snapshot' => $snapshot,
            'updates' => ['data.email' => $owner->email, 'data.password' => 'Owner-Password-2026!', 'data.remember' => false],
            'calls' => [['method' => 'authenticate', 'params' => []]],
        ]]])->assertOk();
        $this->assertAuthenticatedAs($owner);
        $page = $this->get('/admin/maintenance')->assertOk();
        $snapshot = $this->snapshot($page->getContent(), 'maintenance');
        $response = $this->postJson('/livewire/update', ['components' => [[
            'snapshot' => $snapshot, 'updates' => [],
            'calls' => [['method' => 'mountAction', 'params' => ['changeState']]],
        ]]])->assertOk();
        $snapshot = $response->json('components.0.snapshot');
        $this->postJson('/livewire/update', ['components' => [[
            'snapshot' => $snapshot,
            'updates' => ['mountedActionsData.0.enabled' => false, 'mountedActionsData.0.reason' => 'Recovered via owner login.'],
            'calls' => [['method' => 'callMountedAction', 'params' => []]],
        ]]])->assertOk();
        $this->assertFalse(app(SiteMaintenance::class)->state()['enabled']);
        $this->get('/')->assertOk();
    }

    public function test_validation_and_visitor_message_escaping(): void
    {
        $owner = $this->user(true);
        $this->actingAs($owner)->withSession(['admin_session_version' => $owner->session_version]);
        Livewire::test(Maintenance::class)->callAction('changeState', data: [
            'enabled' => true, 'message' => str_repeat('x', 301), 'reason' => '',
        ])->assertHasActionErrors(['message', 'reason']);
        $this->assertFalse(app(SiteMaintenance::class)->state()['enabled']);
        app(SiteMaintenance::class)->update($owner, [
            'enabled' => true, 'message' => '<script>alert(1)</script>', 'reason' => 'Escaping test.',
        ]);
        $this->get('/')->assertStatus(503)->assertSee('&lt;script&gt;', false)->assertDontSee('<script>', false);
    }

    public function test_admin_transport_exemption_does_not_bypass_csrf_or_snapshot_checks(): void
    {
        $this->enable();
        $snapshot = $this->snapshot($this->get('/admin/login')->assertOk()->getContent(), 'login');
        $tampered = json_decode($snapshot, true);
        $tampered['data']['injected'] = true;
        foreach ([false => 419, true => 500] as $debug => $status) {
            config(['app.debug' => (bool) $debug]);
            $this->withHeader('X-Livewire', 'true')->postJson('/livewire/update', ['components' => [[
                'snapshot' => json_encode($tampered), 'updates' => [], 'calls' => [],
            ]]])->assertStatus($status);
            $this->assertGuest();
            $this->assertTrue(app(SiteMaintenance::class)->state()['enabled']);
        }
        config(['app.debug' => false]);

        $this->app['env'] = 'production';
        config(['app.url' => 'https://localhost']);
        $this->postJson('https://localhost/livewire/update', ['components' => [[
            'snapshot' => $snapshot, 'updates' => [], 'calls' => [],
        ]]])->assertStatus(419);
    }

    public function test_malformed_stored_state_fails_closed_without_locking_out_admin_login(): void
    {
        Setting::create(['key' => SiteMaintenance::KEY, 'value' => '{broken']);
        $this->get('/')->assertStatus(503)->assertSee(SiteMaintenance::DEFAULT_MESSAGE);
        $this->get('/admin/login')->assertOk();
    }

    public function test_changes_are_immediate_despite_cached_site_settings_and_preserve_other_settings(): void
    {
        $owner = $this->user(true);
        Setting::create(['key' => 'unrelated', 'value' => 'keep']);
        cache()->put('site_settings', collect([SiteMaintenance::KEY => '{"enabled":false}']), 300);
        $this->enable();
        $this->get('/')->assertStatus(503);
        app(SiteMaintenance::class)->update($owner, ['enabled' => false, 'message' => 'Test', 'reason' => 'Open again.']);
        $this->get('/')->assertOk();
        $this->assertDatabaseHas('settings', ['key' => 'unrelated', 'value' => 'keep']);
    }

    private function enable(): void
    {
        Setting::updateOrCreate(['key' => SiteMaintenance::KEY], ['value' => json_encode([
            'enabled' => true, 'message' => SiteMaintenance::DEFAULT_MESSAGE,
        ])]);
    }

    private function snapshot(string $html, string $name): string
    {
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);
        foreach ($matches[1] as $encoded) {
            $snapshot = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (str_contains(json_decode($snapshot, true)['memo']['name'], $name)) {
                return $snapshot;
            }
        }
        $this->fail('Livewire component snapshot not found.');
    }

    private function user(bool $owner): User
    {
        $role = Role::findOrCreate($owner ? AdminAccess::OWNER_ROLE : AdminAccess::USER_ADMIN_ROLE);
        $permissions = [Permission::findOrCreate(AdminAccess::PANEL_PERMISSION)];
        if ($owner) {
            $permissions[] = Permission::findOrCreate(AdminAccess::MANAGE_SITE_SETTINGS_PERMISSION);
        }
        $role->syncPermissions($permissions);
        $user = User::create(['name' => 'Maintenance Tester', 'email' => $owner ? 'owner-maintenance@example.test' : 'staff-maintenance@example.test', 'password' => 'Owner-Password-2026!']);
        DB::table('users')->where('id', $user->id)->update(['is_owner' => $owner, 'is_active' => true]);
        $user->refresh()->assignRole($role);

        return $user->refresh();
    }
}
