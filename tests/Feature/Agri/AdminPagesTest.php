<?php

namespace Tests\Feature\Agri;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesFarmData;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use CreatesFarmData, RefreshDatabase;

    public function test_admin_can_create_user_for_own_farm(): void
    {
        $farm = $this->makeFarm();

        $this->actingAs($this->makeUser($farm, 'admin'))
            ->post(route('admin.users.store'), [
                'name' => 'Nouvel agent',
                'email' => 'nouvel-agent@test.dev',
                'role' => 'agent',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect(route('admin.index'));

        $this->assertDatabaseHas('users', ['email' => 'nouvel-agent@test.dev', 'role' => 'agent', 'farm_id' => $farm->id]);
    }

    public function test_manager_cannot_manage_users(): void
    {
        $farm = $this->makeFarm();

        $this->actingAs($this->makeUser($farm, 'manager'))
            ->get(route('admin.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_plot_for_own_farm(): void
    {
        $farm = $this->makeFarm();

        $this->actingAs($this->makeUser($farm, 'admin'))
            ->post(route('admin.plots.store'), [
                'code' => 'A-NEW',
                'name' => 'Nouvelle planche',
                'area' => 1.25,
                'location' => 'Nord',
                'type' => 'plein champ',
                'status' => 'disponible',
            ])
            ->assertRedirect(route('admin.index'));

        $this->assertDatabaseHas('plots', ['farm_id' => $farm->id, 'code' => 'A-NEW', 'area' => 1.25]);
    }

    public function test_admin_cannot_update_own_role(): void
    {
        $farm = $this->makeFarm();
        $admin = $this->makeUser($farm, 'admin');

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $admin), ['role' => 'agent'])
            ->assertForbidden();

        $this->assertEquals('admin', $admin->fresh()->role);
    }

    public function test_admin_cannot_update_user_of_other_farm(): void
    {
        $a = $this->makeFarm('Ferme A');
        $b = $this->makeFarm('Ferme B');
        $userB = $this->makeUser($b, 'agent');

        $this->actingAs($this->makeUser($a, 'admin'))
            ->patch(route('admin.users.update', $userB), ['role' => 'manager'])
            ->assertNotFound();

        $this->assertEquals('agent', $userB->fresh()->role);
    }
}
