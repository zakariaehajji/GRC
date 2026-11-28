<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Engagement;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EngagementManagementTest extends TestCase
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

    public function test_consultant_can_create_engagement_with_generated_reference(): void
    {
        $user = $this->actingConsultant();
        $client = Client::factory()->create(['created_by' => $user->id]);

        $response = $this->postJson('/api/v1/engagements', [
            'client_id' => $client->id,
            'title' => 'ISO Readiness',
            'engagement_type' => 'ISO 27001 readiness assessment',
            'scope' => 'Corporate IT',
            'status' => 'planning',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.client_id', $client->id)
            ->assertJsonPath('data.title', 'ISO Readiness');

        $this->assertMatchesRegularExpression('/^ENG-\d{4}-\d{4}$/', $response->json('data.reference'));
    }

    public function test_engagement_belongs_to_correct_client(): void
    {
        $user = $this->actingConsultant();
        $clientA = Client::factory()->create(['created_by' => $user->id, 'company_name' => 'Client A']);
        $clientB = Client::factory()->create(['created_by' => $user->id, 'company_name' => 'Client B']);

        $engagement = Engagement::factory()->create([
            'client_id' => $clientA->id,
            'consultant_id' => $user->id,
            'created_by' => $user->id,
            'reference' => 'ENG-2026-0099',
        ]);

        $this->getJson('/api/v1/engagements?client_id='.$clientB->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/engagements?client_id='.$clientA->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $engagement->id);
    }

    public function test_milestones_and_stakeholders_require_matching_engagement(): void
    {
        $user = $this->actingConsultant();
        $client = Client::factory()->create(['created_by' => $user->id]);
        $engagement = Engagement::factory()->create([
            'client_id' => $client->id,
            'consultant_id' => $user->id,
            'created_by' => $user->id,
            'reference' => 'ENG-2026-0100',
        ]);

        $this->postJson('/api/v1/engagements/'.$engagement->id.'/milestones', [
            'title' => 'Discovery complete',
            'status' => 'pending',
        ])->assertCreated()->assertJsonPath('data.client_id', $client->id);

        $this->postJson('/api/v1/engagements/'.$engagement->id.'/stakeholders', [
            'name' => 'Sponsor',
            'role' => 'CISO',
            'email' => 'sponsor@example.com',
        ])->assertCreated()->assertJsonPath('data.client_id', $client->id);

        $this->getJson('/api/v1/engagements/'.$engagement->id.'/dashboard')
            ->assertOk()
            ->assertJsonPath('data.kpis.milestones_total', 1)
            ->assertJsonPath('data.kpis.stakeholders_count', 1);
    }
}
