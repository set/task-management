<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Team;
use App\Models\Task;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Sample Users
        $user1 = User::create([
            'name' => 'Ali Yılmaz',
            'email' => 'ali@example.com',
            'password' => Hash::make('password123'),
        ]);

        $user2 = User::create([
            'name' => 'Ayşe Kaya',
            'email' => 'ayse@example.com',
            'password' => Hash::make('password123'),
        ]);

        $user3 = User::create([
            'name' => 'Mehmet Demir',
            'email' => 'mehmet@example.com',
            'password' => Hash::make('password123'),
        ]);

        // Sample Teams
        $team1 = Team::create([
            'name' => 'Geliştirici Takımı',
            'description' => 'Frontend ve Backend geliştirme takımı',
            'owner_id' => $user1->id,
        ]);

        $team2 = Team::create([
            'name' => 'Tasarım Takımı',
            'description' => 'UI/UX tasarım takımı',
            'owner_id' => $user2->id,
        ]);

        // Add team members
        $team1->members()->attach([$user1->id, $user2->id, $user3->id]);
        $team2->members()->attach([$user2->id, $user3->id]);

        // Sample Tasks
        Task::create([
            'title' => 'API Endpoint Geliştirme',
            'description' => 'User authentication API endpoint\'lerini geliştir',
            'status' => 'in_progress',
            'assigned_user_id' => $user2->id,
            'due_date' => now()->addDays(7),
            'team_id' => $team1->id,
            'created_by' => $user1->id,
        ]);

        Task::create([
            'title' => 'Database Tasarımı',
            'description' => 'Task management için database şeması tasarla',
            'status' => 'completed',
            'assigned_user_id' => $user3->id,
            'due_date' => now()->addDays(3),
            'team_id' => $team1->id,
            'created_by' => $user1->id,
        ]);

        Task::create([
            'title' => 'UI Mockup Hazırlama',
            'description' => 'Ana sayfa için UI mockup hazırla',
            'status' => 'pending',
            'assigned_user_id' => $user3->id,
            'due_date' => now()->addDays(5),
            'team_id' => $team2->id,
            'created_by' => $user2->id,
        ]);

        $this->command->info('Sample data created successfully!');
        $this->command->line('Users:');
        $this->command->line('- ali@example.com (password: password123)');
        $this->command->line('- ayse@example.com (password: password123)');
        $this->command->line('- mehmet@example.com (password: password123)');
    }
}
