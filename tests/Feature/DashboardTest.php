<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authorized_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        \Spatie\Permission\Models\Permission::findOrCreate('case.view', 'web');
        $user->givePermissionTo('case.view');
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
    }
    public function test_users_without_case_permission_cannot_visit_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))->assertForbidden();
    }
}
