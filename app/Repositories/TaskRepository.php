<?php

namespace App\Repositories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class TaskRepository
{
    public function findByUserTeams(User $user, array $filters = []): Collection
    {
        $query = Task::whereHas('team.members', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        });

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['assigned_user_id'])) {
            $query->where('assigned_user_id', $filters['assigned_user_id']);
        }

        if (isset($filters['team_id'])) {
            $query->where('team_id', $filters['team_id']);
        }

        return $query->with(['assignedUser', 'team', 'files'])->get();
    }

    public function findById(int $id): ?Task
    {
        return Task::with(['assignedUser', 'team', 'files'])->find($id);
    }

    public function create(array $data): Task
    {
        return Task::create($data);
    }

    public function update(Task $task, array $data): bool
    {
        return $task->update($data);
    }

    public function delete(Task $task): bool
    {
        return $task->delete();
    }

    public function getUserTasks(User $user, array $filters = []): Collection
    {
        $query = Task::where('assigned_user_id', $user->id);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['team_id'])) {
            $query->where('team_id', $filters['team_id']);
        }

        return $query->with(['assignedUser', 'team', 'files'])->get();
    }

    public function findByTeamAndUser(int $teamId, User $user): Collection
    {
        return Task::where('team_id', $teamId)
            ->whereHas('team.members', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->with(['assignedUser', 'team', 'files'])
            ->get();
    }
}
