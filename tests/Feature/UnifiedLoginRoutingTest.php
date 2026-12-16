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

    public function test_owner_super_admin_and_hr_auto_redirect_to_admin_even_from_portal_login(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('portal'));

        foreach ([RoleName::SuperAdmin->value, RoleName::Owner->value, RoleName::HrAdmin->value] as $role) {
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
}
