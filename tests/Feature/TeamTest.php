<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function authenticatedUser()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;
        
        return [$user, $token];
    }

    /** @test */
    public function user_can_create_team()
    {
        [$user, $token] = $this->authenticatedUser();

        $teamData = [
            'name' => $this->faker->company,
            'description' => $this->faker->text(100),
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/teams', $teamData);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'id', 'name', 'description', 'owner_id',
                        'owner', 'members'
                    ],
                    'message'
                ]);

        $this->assertDatabaseHas('teams', [
            'name' => $teamData['name'],
            'owner_id' => $user->id
        ]);

        // Team owner should be automatically added as member
        $this->assertDatabaseHas('team_members', [
            'team_id' => $response->json('data.id'),
            'user_id' => $user->id
        ]);
    }

    /** @test */
    public function user_can_list_their_teams()
    {
        [$user, $token] = $this->authenticatedUser();
        
        $team = Team::factory()->create(['owner_id' => $user->id]);
        $team->members()->attach($user->id);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/teams');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'data' => [
                            '*' => ['id', 'name', 'description', 'owner', 'members']
                        ]
                    ],
                    'message'
                ]);
    }

    /** @test */
    public function user_can_view_team_details_if_member()
    {
        [$user, $token] = $this->authenticatedUser();
        
        $team = Team::factory()->create(['owner_id' => $user->id]);
        $team->members()->attach($user->id);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/teams/{$team->id}");

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => ['id', 'name', 'description', 'owner', 'members', 'tasks'],
                    'message'
                ]);
    }

    /** @test */
    public function user_cannot_view_team_details_if_not_member()
    {
        [$user, $token] = $this->authenticatedUser();
        
        $otherUser = User::factory()->create();
        $team = Team::factory()->create(['owner_id' => $otherUser->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/teams/{$team->id}");

        $response->assertStatus(403);
    }

    /** @test */
    public function team_owner_can_update_team()
    {
        [$user, $token] = $this->authenticatedUser();
        
        $team = Team::factory()->create(['owner_id' => $user->id]);

        $updateData = [
            'name' => 'Updated Team Name',
            'description' => 'Updated description',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/teams/{$team->id}", $updateData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('teams', [
            'id' => $team->id,
            'name' => $updateData['name'],
            'description' => $updateData['description'],
        ]);
    }

    /** @test */
    public function non_owner_cannot_update_team()
    {
        [$user, $token] = $this->authenticatedUser();
        
        $otherUser = User::factory()->create();
        $team = Team::factory()->create(['owner_id' => $otherUser->id]);
        $team->members()->attach($user->id);

        $updateData = [
            'name' => 'Updated Team Name',
            'description' => 'Updated description',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/teams/{$team->id}", $updateData);

        $response->assertStatus(403);
    }

    /** @test */
    public function team_owner_can_add_member()
    {
        [$user, $token] = $this->authenticatedUser();
        
        $team = Team::factory()->create(['owner_id' => $user->id]);
        $newMember = User::factory()->create();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson("/api/teams/{$team->id}/members", [
            'user_id' => $newMember->id
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $newMember->id
        ]);
    }

    /** @test */
    public function team_owner_can_remove_member()
    {
        [$user, $token] = $this->authenticatedUser();
        
        $team = Team::factory()->create(['owner_id' => $user->id]);
        $member = User::factory()->create();
        $team->members()->attach($member->id);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->deleteJson("/api/teams/{$team->id}/members/{$member->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('team_members', [
            'team_id' => $team->id,
            'user_id' => $member->id
        ]);
    }

    /** @test */
    public function team_owner_cannot_remove_themselves()
    {
        [$user, $token] = $this->authenticatedUser();
        
        $team = Team::factory()->create(['owner_id' => $user->id]);
        $team->members()->attach($user->id);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->deleteJson("/api/teams/{$team->id}/members/{$user->id}");

        $response->assertStatus(400);
    }

    /** @test */
    public function team_owner_can_delete_team()
    {
        [$user, $token] = $this->authenticatedUser();
        
        $team = Team::factory()->create(['owner_id' => $user->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->deleteJson("/api/teams/{$team->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('teams', [
            'id' => $team->id
        ]);
    }
}
