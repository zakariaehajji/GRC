<?php

namespace Tests\Unit;

use App\Models\Client;
use App\Models\Engagement;
use App\Models\User;
use App\Services\EngagementReferenceGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EngagementReferenceGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_incremental_references(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['created_by' => $user->id]);

        Engagement::factory()->create([
            'client_id' => $client->id,
            'consultant_id' => $user->id,
            'created_by' => $user->id,
            'reference' => 'ENG-2026-0001',
        ]);

        $generator = new EngagementReferenceGenerator;

        $this->assertSame('ENG-2026-0002', $generator->generate(2026));
    }
}
