<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\ActivityLogs\ActivityLogIndex;
use App\Livewire\Users\UserIndex;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_seeder_seeds_all_five_roles_idempotently(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(UserSeeder::class);

        $this->assertDatabaseCount('users', 5);

        foreach (UserRole::cases() as $role) {
            $this->assertDatabaseHas('users', [
                'role' => $role->value,
            ]);
        }
    }

    public function test_super_admin_can_create_update_and_delete_users_except_self(): void
    {
        $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Manajemen Pengguna');

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('openCreate')
            ->set('name', 'Staf Baru')
            ->set('email', 'stafbaru@perusahaan.test')
            ->set('role', UserRole::Gudang->value)
            ->set('password', 'password123')
            ->call('save')
            ->assertHasNoErrors();

        $created = User::query()->where('email', 'stafbaru@perusahaan.test')->firstOrFail();
        $this->assertSame(UserRole::Gudang, $created->role);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'user.created',
            'subject_type' => User::class,
            'subject_id' => $created->id,
        ]);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('openEdit', $created->id)
            ->set('role', UserRole::Keuangan->value)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(UserRole::Keuangan, $created->fresh()->role);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('delete', $admin->id)
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('delete', $created->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    public function test_hr_payroll_can_view_users_but_cannot_mutate_users(): void
    {
        $hr = User::factory()->withRole(UserRole::HrPayroll)->create();
        $target = User::factory()->withRole(UserRole::Karyawan)->create();

        $this->actingAs($hr)
            ->get(route('users.index'))
            ->assertOk();

        Livewire::actingAs($hr)
            ->test(UserIndex::class)
            ->call('openCreate')
            ->assertForbidden();

        Livewire::actingAs($hr)
            ->test(UserIndex::class)
            ->call('openEdit', $target->id)
            ->assertForbidden();

        Livewire::actingAs($hr)
            ->test(UserIndex::class)
            ->call('delete', $target->id)
            ->assertForbidden();
    }

    public function test_non_privileged_roles_cannot_access_users_or_activity_logs(): void
    {
        foreach ([UserRole::Gudang, UserRole::Keuangan, UserRole::Karyawan] as $role) {
            $user = User::factory()->withRole($role)->create();

            $this->actingAs($user)
                ->get(route('users.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('activity-logs.index'))
                ->assertForbidden();
        }

        $hr = User::factory()->withRole(UserRole::HrPayroll)->create();
        $this->actingAs($hr)
            ->get(route('activity-logs.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_view_activity_logs(): void
    {
        $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();
        $other = User::factory()->withRole(UserRole::Karyawan)->create();

        $this->actingAs($other)->post(route('logout'));

        $this->actingAs($admin)
            ->get(route('activity-logs.index'))
            ->assertOk()
            ->assertSee('auth.logout');

        Livewire::actingAs($admin)
            ->test(ActivityLogIndex::class)
            ->set('search', 'auth.logout')
            ->assertSee($other->name);
    }
}
