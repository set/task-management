<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    protected function authenticatedUserWithTeam()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;
        $team = Team::factory()->create(['owner_id' => $user->id]);
        $team->members()->attach($user->id);
        
        return [$user, $token, $team];
    }

    /** @test */
    public function user_can_create_task()
    {
        [$user, $token, $team] = $this->authenticatedUserWithTeam();

        $taskData = [
            'title' => $this->faker->sentence,
            'description' => $this->faker->paragraph,
            'team_id' => $team->id,
            'status' => 'pending',
            'due_date' => now()->addDays(7)->format('Y-m-d'),
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/tasks', $taskData);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'id', 'title', 'description', 'team_id', 'assigned_user_id',
                        'status', 'due_date', 'team', 'assigned_user', 'creator', 'files'
                    ],
                    'message'
                ]);

        $this->assertDatabaseHas('tasks', [
            'title' => $taskData['title'],
            'team_id' => $team->id,
            'created_by' => $user->id
        ]);
    }

    /** @test */
    public function user_can_list_tasks_from_their_teams()
    {
        [$user, $token, $team] = $this->authenticatedUserWithTeam();
        
        $task = Task::factory()->create([
            'team_id' => $team->id,
            'assigned_user_id' => $user->id,
            'created_by' => $user->id
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/tasks');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'data' => [
                            '*' => ['id', 'title', 'description', 'status', 'team', 'assigned_user']
                        ]
                    ],
                    'message'
                ]);
    }
}
