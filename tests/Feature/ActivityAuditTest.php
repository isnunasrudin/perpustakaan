<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\ActivityLog;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ActivityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_failure_success_and_logout_are_recorded_without_passwords(): void
    {
        $user = User::factory()->create(['username' => 'audit-user', 'must_change_password' => false]);

        $this->post(route('login.store'), ['username' => 'audit-user', 'password' => 'private-wrong-password'])->assertSessionHasErrors('username');
        $this->assertDatabaseHas('activity_logs', ['action' => 'login_failed', 'actor_username' => 'audit-user', 'user_id' => null]);

        $this->post(route('login.store'), ['username' => 'audit-user', 'password' => 'password'])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['action' => 'login', 'user_id' => $user->id, 'actor_username' => 'audit-user']);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'logout', 'user_id' => $user->id]);
        $this->assertStringNotContainsString('private-wrong-password', ActivityLog::query()->get()->toJson());
        $this->assertSame(1, ActivityLog::query()->where('action', 'login')->count());
        $this->assertSame(1, ActivityLog::query()->where('action', 'login_failed')->count());
    }

    public function test_inactive_account_attempt_is_recorded_as_failed_authentication(): void
    {
        User::factory()->create(['username' => 'inactive-user', 'is_active' => false]);
        $this->post(route('login.store'), ['username' => 'inactive-user', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'login_failed', 'actor_username' => 'inactive-user', 'user_id' => null]);
    }

    public function test_validation_and_throttled_login_are_recorded(): void
    {
        $this->post(route('login.store'), ['username' => 'invalid-user'])->assertSessionHasErrors('password');
        $this->assertDatabaseHas('activity_logs', ['action' => 'login_failed', 'actor_username' => 'invalid-user']);

        for ($index = 0; $index < 4; $index++) {
            $this->post(route('login.store'), ['username' => 'unknown-user', 'password' => 'wrong']);
        }

        $this->post(route('login.store'), ['username' => 'unknown-user', 'password' => 'wrong'])->assertStatus(429);
        $this->assertDatabaseHas('activity_logs', ['action' => 'login_failed', 'actor_username' => 'unknown-user', 'status_code' => 429]);
    }

    public function test_public_access_and_unauthorized_access_are_recorded(): void
    {
        $this->get(route('catalog.index'))->assertOk();
        $this->assertDatabaseHas('activity_logs', ['action' => 'viewed', 'route_name' => 'catalog.index', 'user_id' => null, 'status_code' => 200]);

        $this->get(route('logs.index'))->assertRedirect(route('login'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'access_denied', 'route_name' => 'logs.index', 'user_id' => null]);

        $student = User::factory()->create(['role' => Role::Siswa, 'must_change_password' => false]);
        $this->actingAs($student)->get(route('logs.index'))->assertForbidden();
        $this->assertDatabaseHas('activity_logs', ['action' => 'access_denied', 'route_name' => 'logs.index', 'user_id' => $student->id, 'status_code' => 403]);
    }

    public function test_password_changes_and_failed_changes_are_audited(): void
    {
        $user = User::factory()->create(['must_change_password' => false]);
        $this->actingAs($user)->put(route('profile.update'), ['current_password' => 'wrong', 'password' => 'new-secret-password', 'password_confirmation' => 'new-secret-password'])->assertSessionHasErrors('current_password');
        $this->assertDatabaseHas('activity_logs', ['action' => 'password_failed', 'user_id' => $user->id]);

        $this->put(route('profile.update'), ['current_password' => 'password', 'password' => 'new-secret-password', 'password_confirmation' => 'new-secret-password'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_logs', ['action' => 'password_changed', 'user_id' => $user->id]);
        $this->assertStringNotContainsString('new-secret-password', ActivityLog::query()->get()->toJson());
    }

    public function test_account_changes_are_recorded_with_actor_and_subject(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin]);
        $this->actingAs($admin);
        $member = User::factory()->create();
        $member->update(['is_active' => false]);
        $member->delete();

        foreach (['created', 'updated', 'deleted'] as $action) {
            $this->assertDatabaseHas('activity_logs', ['action' => $action, 'user_id' => $admin->id, 'subject_type' => User::class, 'subject_id' => $member->id]);
        }
    }

    public function test_circulation_and_fine_operations_are_recorded(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin, 'must_change_password' => false]);
        $member = User::factory()->create(['must_change_password' => false]);
        $copy = BookCopy::factory()->create();
        $this->actingAs($admin)->post(route('circulation.store'), ['inventory_code' => $copy->inventory_code, 'member' => $member->username])->assertSessionHasNoErrors();
        $loan = Loan::query()->where('book_copy_id', $copy->id)->firstOrFail();
        $this->assertDatabaseHas('activity_logs', ['action' => 'created', 'subject_type' => Loan::class, 'subject_id' => $loan->id, 'user_id' => $admin->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'submitted', 'route_name' => 'circulation.store']);

        $loan->update(['due_at' => now()->subDays(2)]);
        $this->post(route('circulation.return', $loan))->assertSessionHasNoErrors();
        $fine = Fine::query()->where('loan_id', $loan->id)->firstOrFail();
        $this->assertDatabaseHas('activity_logs', ['action' => 'created', 'subject_type' => Fine::class, 'subject_id' => $fine->id]);
        $this->post(route('fines.pay', $fine))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_logs', ['action' => 'updated', 'subject_type' => Fine::class, 'subject_id' => $fine->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'submitted', 'route_name' => 'fines.pay']);
    }

    public function test_administrator_can_find_failed_logins_by_username(): void
    {
        $admin = User::factory()->create(['role' => Role::Admin, 'must_change_password' => false]);
        $this->post(route('login.store'), ['username' => 'unknown-visitor', 'password' => 'wrong']);
        $this->actingAs($admin)->get(route('logs.index', ['action' => 'login_failed', 'q' => 'unknown-visitor']), ['X-Inertia' => 'true', 'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? ''])
            ->assertOk()->assertJsonPath('props.logs.data.0.actor_username', 'unknown-visitor')->assertJsonPath('props.logs.data.0.action', 'login_failed');
    }

    public function test_sip_command_failure_is_audited(): void
    {
        // The framework disables Symfony command event forwarding in tests by default.
        app(Kernel::class)->rerouteSymfonyCommandEvents()->setArtisan(null);

        $exitCode = Artisan::call('sip:reorganize-collections', ['--book' => 'invalid']);

        $this->assertNotSame(0, $exitCode);
        $this->assertDatabaseHas('activity_logs', ['action' => 'command_started', 'description' => 'Memulai command sip:reorganize-collections [dry-run]']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'command_failed']);

        $this->assertSame(0, Artisan::call('sip:call-numbers'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'command', 'description' => 'Command sip:call-numbers selesai (exit 0)']);
    }
}
