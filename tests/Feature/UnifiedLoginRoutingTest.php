<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Filament\Admin\Pages\Login as AdminLogin;
use App\Filament\Employee\Pages\Login as PortalLogin;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UnifiedLoginRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_pages_do_not_render_portal_switcher(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertDontSee('km-auth-portal');

        $this->get('/portal/login')
            ->assertOk()
            ->assertDontSee('km-auth-portal');
    }

    public function test_owner_and_hr_auto_redirect_to_admin_even_from_portal_login(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('portal'));

        foreach ([RoleName::Owner->value, RoleName::HrAdmin->value] as $role) {
            $user = User::factory()->create([
                'password' => Hash::make('Secret123!'),
                'is_active' => true,
            ]);
            $user->assignRole($role);

            Livewire::test(PortalLogin::class)
                ->fillForm([
                    'email' => $user->email,
                    'password' => 'Secret123!',
                ])
                ->call('authenticate')
                ->assertRedirect('/admin');

            $this->assertAuthenticatedAs($user);
            auth()->logout();
        }
    }

    public function test_employee_auto_redirects_to_portal_even_from_admin_login(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $employeeUser = User::factory()->create([
            'password' => Hash::make('Secret123!'),
            'is_active' => true,
        ]);
        $employeeUser->assignRole(RoleName::Employee->value);

        Livewire::test(AdminLogin::class)
            ->fillForm([
                'email' => $employeeUser->email,
                'password' => 'Secret123!',
            ])
            ->call('authenticate')
            ->assertRedirect('/portal');

        $this->assertAuthenticatedAs($employeeUser);
    }

    public function test_login_accepts_email_with_different_letter_case(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $user = User::factory()->create([
            'email' => 'Mixed.Case@Example.com',
            'password' => Hash::make('Secret123!'),
            'is_active' => true,
        ]);
        $user->assignRole(RoleName::Employee->value);

        Livewire::test(AdminLogin::class)
            ->fillForm([
                'email' => 'mixed.case@example.com',
                'password' => 'Secret123!',
            ])
            ->call('authenticate')
            ->assertRedirect('/portal');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_shows_clear_message_when_account_has_no_role(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $user = User::factory()->create([
            'password' => Hash::make('Secret123!'),
            'is_active' => true,
        ]);

        Livewire::test(AdminLogin::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'Secret123!',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email' => 'Your account has no workspace access yet. Please contact your system Owner.']);

        $this->assertGuest();
    }
}
