<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Auth\Login;
use App\Livewire\Profile\EditProfile;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke Akun Anda');
    }

    public function test_guest_cannot_access_dashboard_or_profile(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_user_can_login_and_activity_log_is_recorded(): void
    {
        $user = User::factory()->withRole(UserRole::Keuangan)->create([
            'password' => 'secret1234',
        ]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'secret1234')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'password' => 'secret1234',
        ]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'wrong-password')
            ->call('authenticate')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'password' => 'secret1234',
        ]);

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Login::class)
                ->set('email', $user->email)
                ->set('password', 'wrong-password')
                ->call('authenticate')
                ->assertHasErrors(['email']);
        }

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'secret1234')
            ->call('authenticate')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout_and_activity_log_is_recorded(): void
    {
        $user = User::factory()->withRole(UserRole::Gudang)->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'auth.logout',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);
    }

    public function test_user_can_update_own_profile_and_password(): void
    {
        $user = User::factory()->withRole(UserRole::Karyawan)->create([
            'name' => 'Nama Lama',
            'password' => 'old-password',
        ]);

        Livewire::actingAs($user)
            ->test(EditProfile::class)
            ->set('name', 'Nama Baru')
            ->set('email', 'baru@perusahaan.test')
            ->call('updateProfile')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@perusahaan.test', $user->email);
        $this->assertSame(UserRole::Karyawan, $user->role);

        Livewire::actingAs($user)
            ->test(EditProfile::class)
            ->set('current_password', 'old-password')
            ->set('password', 'new-password-123')
            ->set('password_confirmation', 'new-password-123')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'profile.password_updated',
        ]);
    }

    public function test_demo_accounts_work_in_non_production_and_are_disabled_in_production(): void
    {
        $this->seed(UserSeeder::class);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Akun Demo')
            ->assertSee('superadmin@perusahaan.test');

        Livewire::test(Login::class)
            ->call('loginDemo', 'invalid@perusahaan.test')
            ->assertForbidden();

        Livewire::test(Login::class)
            ->call('loginDemo', 'karyawan@perusahaan.test')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertSame('karyawan@perusahaan.test', auth()->user()->email);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => auth()->id(),
            'action' => 'auth.login',
        ]);

        auth()->logout();
        $this->app->detectEnvironment(fn () => 'production');

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Akun Demo');

        Livewire::test(Login::class)
            ->call('loginDemo', 'karyawan@perusahaan.test')
            ->assertNotFound();
    }
}
