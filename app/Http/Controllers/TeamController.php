<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeamRequest;
use App\Services\TeamService;
use App\Services\UserService;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class TeamController extends Controller
{
    public function __construct(
        private TeamService $teamService,
        private UserService $userService
    ) {}

    #[OA\Get(
        path: "/api/teams",
        summary: "Get all teams",
        description: "Get all teams for authenticated user",
        tags: ["Teams"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: "Teams retrieved successfully"
            ),
            new OA\Response(
                response: 401,
                description: "Unauthorized"
            )
        ]
    )]
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $teams = $this->teamService->getUserTeams($user);

            return response()->json([
                'success' => true,
                'data' => $teams,
                'message' => 'Takımlar listelendi'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Takımlar listelenemedi'
            ], 500);
        }
    }

    #[OA\Post(
        path: "/api/teams",
        summary: "Create a new team",
        description: "Create a new team",
        tags: ["Teams"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["name"],
                properties: [
                    new OA\Property(property: "name", type: "string", example: "Development Team"),
                    new OA\Property(property: "description", type: "string", example: "Team description")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Team created successfully"
            ),
            new OA\Response(
                response: 422,
                description: "Validation error"
            )
        ]
    )]
    public function store(TeamRequest $request)
    {
        try {
            $team = Team::create([
                'name' => $request->name,
                'description' => $request->description,
                'owner_id' => $request->user()->id,
            ]);

            // Takım sahibini otomatik olarak üye yap
            $team->members()->attach($request->user()->id);

            $team->load(['owner', 'members']);

            return response()->json([
                'success' => true,
                'data' => $team,
                'message' => 'Takım oluşturuldu'
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Takım oluşturulamadı'
            ], 500);
        }
    }

    #[OA\Get(
        path: "/api/teams/{id}",
        summary: "Get a specific team",
        description: "Get a specific team by ID",
        tags: ["Teams"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Team ID",
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Team retrieved successfully"
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden"
            ),
            new OA\Response(
                response: 404,
                description: "Team not found"
            )
        ]
    )]
    public function show(Team $team, Request $request)
    {
        try {
            // Sadece takım üyeleri görüntüleyebilir
            if (!$team->isMember($request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bu takıma erişim yetkiniz yok'
                ], 403);
            }

            $team->load(['owner', 'members', 'tasks']);

            return response()->json([
                'success' => true,
                'data' => $team,
                'message' => 'Takım detayları getirildi'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Takım bulunamadı'
            ], 404);
        }
    }

    #[OA\Put(
        path: "/api/teams/{id}",
        summary: "Update a team",
        description: "Update an existing team (only team owner can update)",
        tags: ["Teams"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Team ID",
                schema: new OA\Schema(type: "integer")
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["name"],
                properties: [
                    new OA\Property(property: "name", type: "string", example: "Updated Development Team"),
                    new OA\Property(property: "description", type: "string", example: "Updated team description")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Team updated successfully"
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden - Only team owner can update"
            ),
            new OA\Response(
                response: 404,
                description: "Team not found"
            ),
            new OA\Response(
                response: 422,
                description: "Validation error"
            )
        ]
    )]
    public function update(TeamRequest $request, Team $team)
    {
        try {
            // Sadece takım sahibi düzenleyebilir
            if (!$team->isOwner($request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bu takımı düzenleme yetkiniz yok'
                ], 403);
            }

            $team->update([
                'name' => $request->name,
                'description' => $request->description,
            ]);

            $team->load(['owner', 'members']);

            return response()->json([
                'success' => true,
                'data' => $team,
                'message' => 'Takım güncellendi'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Takım güncellenemedi'
            ], 500);
        }
    }

    #[OA\Delete(
        path: "/api/teams/{id}",
        summary: "Delete a team",
        description: "Delete an existing team (only team owner can delete)",
        tags: ["Teams"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Team ID",
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Team deleted successfully"
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden - Only team owner can delete"
            ),
            new OA\Response(
                response: 404,
                description: "Team not found"
            )
        ]
    )]
    public function destroy(Team $team, Request $request)
    {
        try {
            // Sadece takım sahibi silebilir
            if (!$team->isOwner($request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bu takımı silme yetkiniz yok'
                ], 403);
            }

            $team->delete();

            return response()->json([
                'success' => true,
                'message' => 'Takım silindi'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Takım silinemedi'
            ], 500);
        }
    }

    #[OA\Post(
        path: "/api/teams/{id}/members",
        summary: "Add member to team",
        description: "Add a member to the team",
        tags: ["Teams"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Team ID",
                schema: new OA\Schema(type: "integer")
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["user_id"],
                properties: [
                    new OA\Property(property: "user_id", type: "integer", example: 2)
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Member added successfully"
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden"
            ),
            new OA\Response(
                response: 422,
                description: "Validation error"
            )
        ]
    )]
    public function addMember(Team $team, Request $request)
    {
        try {
            // Sadece takım sahibi üye ekleyebilir
            if (!$team->isOwner($request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bu takıma üye ekleme yetkiniz yok'
                ], 403);
            }

            $request->validate([
                'user_id' => 'required|exists:users,id'
            ]);

            $user = User::find($request->user_id);

            if ($team->isMember($user->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kullanıcı zaten takım üyesi'
                ], 400);
            }

            $team->members()->attach($user->id);

            return response()->json([
                'success' => true,
                'message' => 'Üye takıma eklendi'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Üye eklenemedi'
            ], 500);
        }
    }

    #[OA\Delete(
        path: "/api/teams/{team}/members/{user}",
        summary: "Remove member from team",
        description: "Remove a member from the team (only team owner can remove members)",
        tags: ["Teams"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "team",
                in: "path",
                required: true,
                description: "Team ID",
                schema: new OA\Schema(type: "integer")
            ),
            new OA\Parameter(
                name: "user",
                in: "path",
                required: true,
                description: "User ID to remove from team",
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Member removed successfully"
            ),
            new OA\Response(
                response: 400,
                description: "Bad request - User is not a team member or trying to remove team owner"
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden - Only team owner can remove members"
            ),
            new OA\Response(
                response: 404,
                description: "Team or user not found"
            )
        ]
    )]
    public function removeMember(Team $team, User $user, Request $request)
    {
        try {
            // Sadece takım sahibi üye çıkarabilir
            if (!$team->isOwner($request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bu takımdan üye çıkarma yetkiniz yok'
                ], 403);
            }

            // Takım sahibi kendisini çıkaramaz
            if ($team->isOwner($user->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Takım sahibi takımdan çıkarılamaz'
                ], 400);
            }

            if (!$team->isMember($user->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kullanıcı takım üyesi değil'
                ], 400);
            }

            $team->members()->detach($user->id);

            return response()->json([
                'success' => true,
                'message' => 'Üye takımdan çıkarıldı'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Üye çıkarılamadı'
            ], 500);
        }
    }
}
