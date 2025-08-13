<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Services\TaskService;
use App\Services\TeamService;
use App\Models\Task;
use App\Models\Team;
use App\Models\TaskFile;
use App\Jobs\ProcessTaskNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class TaskController extends Controller
{
    public function __construct(
        private TaskService $taskService,
        private TeamService $teamService
    ) {}

    #[OA\Get(
        path: "/api/tasks",
        summary: "Get all tasks",
        description: "Get all tasks for authenticated user's teams",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "status",
                in: "query",
                description: "Filter by status",
                schema: new OA\Schema(type: "string", enum: ["pending", "in_progress", "completed"])
            ),
            new OA\Parameter(
                name: "assigned_user_id",
                in: "query",
                description: "Filter by assigned user ID",
                schema: new OA\Schema(type: "integer")
            ),
            new OA\Parameter(
                name: "team_id",
                in: "query",
                description: "Filter by team ID",
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Tasks retrieved successfully"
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
            $filters = $request->only(['status', 'assigned_user_id', 'team_id']);
            
            $tasks = $this->taskService->getUserTasks($user, $filters);

            return response()->json([
                'success' => true,
                'data' => $tasks,
                'message' => 'Görevler listelendi'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Görevler listelenemedi'
            ], 500);
        }
    }

    #[OA\Get(
        path: "/api/tasks/assigned",
        summary: "Get assigned tasks",
        description: "Get all tasks assigned to the authenticated user",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "status",
                in: "query",
                description: "Filter by status",
                schema: new OA\Schema(type: "string", enum: ["pending", "in_progress", "completed"])
            ),
            new OA\Parameter(
                name: "team_id",
                in: "query",
                description: "Filter by team ID",
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Assigned tasks retrieved successfully"
            ),
            new OA\Response(
                response: 401,
                description: "Unauthorized"
            )
        ]
    )]
    public function getAssignedTasks(Request $request)
    {
        try {
            $user = $request->user();
            $filters = $request->only(['status', 'team_id']);
            $filters['assigned_user_id'] = $user->id;
            
            $tasks = $this->taskService->getUserTasks($user, $filters);

            return response()->json([
                'success' => true,
                'data' => $tasks,
                'message' => 'Atanan görevler listelendi'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Atanan görevler listelenemedi'
            ], 500);
        }
    }

    #[OA\Post(
        path: "/api/tasks",
        summary: "Create a new task",
        description: "Create a new task in a team",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["title", "team_id"],
                properties: [
                    new OA\Property(property: "title", type: "string", example: "Task title"),
                    new OA\Property(property: "description", type: "string", example: "Task description"),
                    new OA\Property(property: "team_id", type: "integer", example: 1),
                    new OA\Property(property: "assigned_user_id", type: "integer", example: 2),
                    new OA\Property(property: "priority", type: "string", enum: ["low", "medium", "high"], example: "medium"),
                    new OA\Property(property: "due_date", type: "string", format: "date", example: "2024-12-31")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Task created successfully"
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
    public function store(TaskRequest $request)
    {
        try {
            $team = Team::find($request->team_id);
            
            // Sadece takım üyeleri görev oluşturabilir
            if (!$team->isMember($request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bu takımda görev oluşturma yetkiniz yok'
                ], 403);
            }

            // Eğer assigned_user_id varsa, kullanıcının takım üyesi olup olmadığını kontrol et
            if ($request->assigned_user_id) {
                if (!$team->isMember($request->assigned_user_id)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Atanan kullanıcı takım üyesi değil'
                    ], 400);
                }
            }

            $task = Task::create([
                'title' => $request->title,
                'description' => $request->description,
                'status' => $request->status ?? 'pending',
                'assigned_user_id' => $request->assigned_user_id,
                'due_date' => $request->due_date,
                'team_id' => $request->team_id,
                'created_by' => $request->user()->id,
            ]);

            $task->load(['team', 'assignedUser', 'creator', 'files']);

            // Queue notification for task creation
            if ($task->assignedUser && $task->assignedUser->id !== $request->user()->id) {
                ProcessTaskNotification::dispatch($task, $task->assignedUser, 'created')
                    ->delay(now()->addSeconds(5)); // 5 saniye gecikme ile
            }
            
            return response()->json([
                'success' => true,
                'data' => $task,
                'message' => 'Görev oluşturuldu'
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Görev oluşturulamadı'
            ], 500);
        }
    }

    #[OA\Get(
        path: "/api/tasks/{id}",
        summary: "Get a specific task",
        description: "Get a specific task by ID",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Task ID",
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Task retrieved successfully"
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden"
            ),
            new OA\Response(
                response: 404,
                description: "Task not found"
            )
        ]
    )]
    public function show(Task $task, Request $request)
    {
        try {
            // Sadece takım üyeleri görüntüleyebilir
            if (!$task->team->isMember($request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bu göreve erişim yetkiniz yok'
                ], 403);
            }

            $task->load(['team', 'assignedUser', 'creator', 'files']);

            return response()->json([
                'success' => true,
                'data' => $task,
                'message' => 'Görev detayları getirildi'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Görev bulunamadı'
            ], 404);
        }
    }

    #[OA\Put(
        path: "/api/tasks/{id}",
        summary: "Update a task",
        description: "Update an existing task",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Task ID",
                schema: new OA\Schema(type: "integer")
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "title", type: "string", example: "Updated task title"),
                    new OA\Property(property: "description", type: "string", example: "Updated task description"),
                    new OA\Property(property: "status", type: "string", enum: ["pending", "in_progress", "completed"], example: "in_progress"),
                    new OA\Property(property: "assigned_user_id", type: "integer", example: 2),
                    new OA\Property(property: "priority", type: "string", enum: ["low", "medium", "high"], example: "high"),
                    new OA\Property(property: "due_date", type: "string", format: "date", example: "2024-12-31")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Task updated successfully"
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden"
            ),
            new OA\Response(
                response: 404,
                description: "Task not found"
            )
        ]
    )]
    public function update(TaskRequest $request, Task $task)
    {
        try {
            // Sadece takım üyeleri güncelleyebilir
            if (!$task->team->isMember($request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bu görevi güncelleme yetkiniz yok'
                ], 403);
            }

            // Eğer assigned_user_id değiştiriliyorsa, yeni kullanıcının takım üyesi olup olmadığını kontrol et
            if ($request->assigned_user_id && $request->assigned_user_id != $task->assigned_user_id) {
                if (!$task->team->isMember($request->assigned_user_id)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Atanan kullanıcı takım üyesi değil'
                    ], 400);
                }
            }

            $oldStatus = $task->status;
            $oldAssignedUserId = $task->assigned_user_id;
            
            $task->update([
                'title' => $request->title,
                'description' => $request->description,
                'status' => $request->status ?? $task->status,
                'assigned_user_id' => $request->assigned_user_id,
                'due_date' => $request->due_date,
            ]);

            // Status completed'a değiştiyse notification gönder
            if ($oldStatus !== 'completed' && $task->status === 'completed') {
                if ($task->assignedUser) {
                    ProcessTaskNotification::dispatch($task, $task->assignedUser, 'completed');
                }
            }

            // Görev yeni birine atandıysa notification gönder
            if ($oldAssignedUserId !== $task->assigned_user_id && $task->assignedUser) {
                ProcessTaskNotification::dispatch($task, $task->assignedUser, 'assigned');
            }

            // Görev güncellendiğinde tüm ilgili kişilere notification
            if ($task->assignedUser && $task->assignedUser->id !== $request->user()->id) {
                ProcessTaskNotification::dispatch($task, $task->assignedUser, 'updated');
            }

            $task->load(['team', 'assignedUser', 'creator', 'files']);

            return response()->json([
                'success' => true,
                'data' => $task,
                'message' => 'Görev güncellendi'
            ]);        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Görev güncellenemedi'
            ], 500);
        }
    }

    #[OA\Delete(
        path: "/api/tasks/{id}",
        summary: "Delete a task",
        description: "Delete an existing task",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Task ID",
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Task deleted successfully"
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden"
            ),
            new OA\Response(
                response: 404,
                description: "Task not found"
            )
        ]
    )]
    public function destroy(Task $task, Request $request)
    {
        try {
            // Sadece görev oluşturan veya takım sahibi silebilir
            if ($task->created_by !== $request->user()->id && !$task->team->isOwner($request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bu görevi silme yetkiniz yok'
                ], 403);
            }

            // İlişkili dosyaları sil
            foreach ($task->files as $file) {
                Storage::delete($file->file_path);
            }

            $task->delete();

            return response()->json([
                'success' => true,
                'message' => 'Görev silindi'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Görev silinemedi'
            ], 500);
        }
    }

    #[OA\Post(
        path: "/api/tasks/{id}/files",
        summary: "Upload file to task",
        description: "Upload a file to a specific task",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Task ID",
                schema: new OA\Schema(type: "integer")
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: "multipart/form-data",
                schema: new OA\Schema(
                    required: ["file"],
                    properties: [
                        new OA\Property(
                            property: "file",
                            type: "string",
                            format: "binary",
                            description: "File to upload"
                        )
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "File uploaded successfully"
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
    public function uploadFile(Task $task, Request $request)
    {
        try {
            // Sadece takım üyeleri dosya yükleyebilir
            if (!$task->team->isMember($request->user()->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bu göreve dosya yükleme yetkiniz yok'
                ], 403);
            }

            $request->validate([
                'file' => 'required|file|max:10240', // 10MB
            ]);

            $file = $request->file('file');
            $filename = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $filePath = $file->storeAs('task-files', $filename, 'public');

            $taskFile = TaskFile::create([
                'task_id' => $task->id,
                'filename' => $filename,
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $filePath,
            ]);

            return response()->json([
                'success' => true,
                'data' => $taskFile,
                'message' => 'Dosya yüklendi'
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dosya yüklenemedi'
            ], 500);
        }
    }
}
