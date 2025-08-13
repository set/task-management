<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Models\TaskFile;
use App\Repositories\TaskRepository;
use App\Events\TaskAssigned;
use App\Events\TaskCompleted;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TaskService
{
    public function __construct(
        private TaskRepository $taskRepository
    ) {}

    public function getUserTasks(User $user, array $filters = []): Collection
    {
        return $this->taskRepository->findByUserTeams($user, $filters);
    }

    public function getAssignedTasks(User $user, array $filters = []): Collection
    {
        return $this->taskRepository->getUserTasks($user, $filters);
    }

    public function getTask(int $id): ?Task
    {
        return $this->taskRepository->findById($id);
    }

    public function createTask(array $data, User $creator): Task
    {
        $taskData = [
            'title' => $data['title'],
            'description' => $data['description'],
            'status' => $data['status'] ?? 'pending',
            'due_date' => $data['due_date'] ?? null,
            'assigned_user_id' => $data['assigned_user_id'] ?? null,
            'team_id' => $data['team_id'],
            'created_by' => $creator->id,
        ];

        $task = $this->taskRepository->create($taskData);

        // Handle file uploads
        if (isset($data['files'])) {
            $this->handleFileUploads($task, $data['files']);
        }

        // Fire event if task is assigned
        if ($task->assigned_user_id) {
            event(new TaskAssigned($task));
        }

        return $task;
    }

    public function updateTask(Task $task, array $data, User $user): Task
    {
        $oldStatus = $task->status;
        $oldAssignedUserId = $task->assigned_user_id;

        $updateData = array_filter([
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'assigned_user_id' => $data['assigned_user_id'] ?? null,
        ], fn($value) => $value !== null);

        $this->taskRepository->update($task, $updateData);
        $task->refresh();

        // Handle file uploads
        if (isset($data['files'])) {
            $this->handleFileUploads($task, $data['files']);
        }

        // Fire events based on changes
        if ($task->assigned_user_id !== $oldAssignedUserId && $task->assigned_user_id) {
            event(new TaskAssigned($task));
        }

        if ($task->status === 'completed' && $oldStatus !== 'completed') {
            event(new TaskCompleted($task));
        }

        return $task;
    }

    public function deleteTask(Task $task): bool
    {
        // Delete associated files from storage
        foreach ($task->files as $file) {
            Storage::disk('private')->delete($file->file_path);
        }

        return $this->taskRepository->delete($task);
    }

    public function assignTask(Task $task, int $userId): Task
    {
        $this->taskRepository->update($task, ['assigned_user_id' => $userId]);
        $task->refresh();

        event(new TaskAssigned($task));

        return $task;
    }

    public function completeTask(Task $task): Task
    {
        $oldStatus = $task->status;
        
        $this->taskRepository->update($task, ['status' => 'completed']);
        $task->refresh();

        if ($oldStatus !== 'completed') {
            event(new TaskCompleted($task));
        }

        return $task;
    }

    private function handleFileUploads(Task $task, array $files): void
    {
        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();
                $filePath = $file->storeAs('task-files', $fileName, 'private');

                TaskFile::create([
                    'task_id' => $task->id,
                    'original_name' => $file->getClientOriginalName(),
                    'file_name' => $fileName,
                    'file_path' => $filePath,
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                ]);
            }
        }
    }
}
