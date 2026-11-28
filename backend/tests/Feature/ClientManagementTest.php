<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function actingConsultant(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('name', 'consultant')->value('id'));
        $user->load('roles.permissions');
        Sanctum::actingAs($user);

        return $user;
    }

    private function actingViewer(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('name', 'viewer')->value('id'));
        $user->load('roles.permissions');
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_consultant_can_create_and_list_clients(): void
    {
        $this->actingConsultant();

        $create = $this->postJson('/api/v1/clients', [
            'company_name' => 'Secure Corp',
            'industry' => 'Finance',
            'country' => 'Morocco',
            'city' => 'Casablanca',
            'email' => 'contact@secure.example',
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.company_name', 'Secure Corp');

        $this->getJson('/api/v1/clients?search=Secure')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_viewer_cannot_create_clients(): void
    {
        $this->actingViewer();

        $this->postJson('/api/v1/clients', [
            'company_name' => 'Forbidden Corp',
        ])->assertForbidden();
    }

    public function test_consultant_can_archive_client(): void
    {
        $user = $this->actingConsultant();
        $client = Client::factory()->create(['created_by' => $user->id]);

        $this->postJson('/api/v1/clients/'.$client->id.'/archive')
            ->assertOk()
            ->assertJsonPath('data.status', 'archived');
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/clients')->assertUnauthorized();
    }
}
