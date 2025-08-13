<?php

namespace App\Services;

use App\Models\Team;
use App\Models\User;
use App\Repositories\TeamRepository;
use Illuminate\Database\Eloquent\Collection;

class TeamService
{
    public function __construct(
        private TeamRepository $teamRepository
    ) {}

    public function getUserTeams(User $user): Collection
    {
        return $this->teamRepository->findByUser($user);
    }

    public function getTeam(int $id): ?Team
    {
        return $this->teamRepository->findById($id);
    }

    public function createTeam(array $data, User $creator): Team
    {
        $teamData = [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'created_by' => $creator->id,
        ];

        $team = $this->teamRepository->create($teamData);

        // Add creator as team member
        $this->teamRepository->addMember($team, $creator);

        return $team;
    }

    public function updateTeam(Team $team, array $data): Team
    {
        $updateData = array_filter([
            'name' => $data['name'] ?? null,
            'description' => $data['description'] ?? null,
        ], fn($value) => $value !== null);

        $this->teamRepository->update($team, $updateData);
        
        return $team->refresh();
    }

    public function deleteTeam(Team $team): bool
    {
        return $this->teamRepository->delete($team);
    }

    public function addMember(Team $team, User $user): void
    {
        if (!$this->teamRepository->isUserMember($team, $user)) {
            $this->teamRepository->addMember($team, $user);
        }
    }

    public function removeMember(Team $team, User $user): void
    {
        $this->teamRepository->removeMember($team, $user);
    }

    public function isUserMember(Team $team, User $user): bool
    {
        return $this->teamRepository->isUserMember($team, $user);
    }
}
