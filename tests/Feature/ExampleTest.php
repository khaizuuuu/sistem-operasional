<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_at_home_is_redirected_to_login(): void
    {
        $this->get('/')
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_at_home_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->withRole(UserRole::Karyawan)->create();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_sidebar_renders_collapsible_dropdowns_and_opens_active_section(): void
    {
        $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();

        $this->actingAs($admin)
            ->get(route('archives.index'))
            ->assertOk()
            ->assertSee('navbar-dark bg-primary')
            ->assertSee('id="sidebarToggle"', false)
            ->assertSee('id="appShell"', false)
            ->assertSee('id="sidebarNav"', false)
            ->assertSee('id="sidebarBackdrop"', false)
            ->assertSee('flex-grow-1 min-w-0', false)
            ->assertSee('bi bi-box-seam')
            ->assertSee('<details class="sidebar-group" open>', false)
            ->assertSee('<summary', false)
            ->assertSee('HRIS')
            ->assertSee('Payroll')
            ->assertSee('Operasional')
            ->assertSee('Arsip')
            ->assertSee('Master Data')
            ->assertSee('Referensi Tarif')
            ->assertSee('Sistem');
    }
}
