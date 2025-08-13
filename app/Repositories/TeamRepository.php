<?php

namespace App\Repositories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class TeamRepository
{
    public function findByUser(User $user): Collection
    {
        return Team::whereHas('members', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->with('members')->get();
    }

    public function findById(int $id): ?Team
    {
        return Team::with(['members', 'tasks'])->find($id);
    }

    public function create(array $data): Team
    {
        return Team::create($data);
    }

    public function update(Team $team, array $data): bool
    {
        return $team->update($data);
    }

    public function delete(Team $team): bool
    {
        return $team->delete();
    }

    public function addMember(Team $team, User $user): void
    {
        $team->members()->attach($user->id);
    }

    public function removeMember(Team $team, User $user): void
    {
        $team->members()->detach($user->id);
    }

    public function isUserMember(Team $team, User $user): bool
    {
        return $team->members()->where('user_id', $user->id)->exists();
    }
}
