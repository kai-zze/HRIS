<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_the_application_redirects_root_to_admin_panel(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/admin');
    }

    public function test_unauthenticated_user_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_unauthenticated_user_is_redirected_to_portal_login(): void
    {
        $this->get('/portal')->assertRedirect('/portal/login');
    }

    public function test_login_pages_render_for_unauthenticated_users(): void
    {
        $this->get('/admin/login')->assertOk();
        $this->get('/portal/login')->assertOk();
    }
}
