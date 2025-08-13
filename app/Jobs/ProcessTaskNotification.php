<?php

namespace App\Jobs;

use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessTaskNotification implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public $tries = 3;
    public $timeout = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Task $task,
        public User $user,
        public string $action = 'created'
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info("Processing task notification", [
                'task_id' => $this->task->id,
                'user_id' => $this->user->id,
                'action' => $this->action,
                'task_title' => $this->task->title
            ]);

            // Simulate notification processing
            // In a real app, you would send email, push notification, etc.
            $this->processNotification();

            Log::info("Task notification processed successfully", [
                'task_id' => $this->task->id,
                'action' => $this->action
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to process task notification", [
                'task_id' => $this->task->id,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Task notification job failed", [
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'action' => $this->action,
            'error' => $exception->getMessage()
        ]);
    }

    private function processNotification(): void
    {
        // Simulate different notification types
        switch ($this->action) {
            case 'created':
                $message = "New task '{$this->task->title}' has been created and assigned to you.";
                break;
            case 'updated':
                $message = "Task '{$this->task->title}' has been updated.";
                break;
            case 'completed':
                $message = "Task '{$this->task->title}' has been marked as completed.";
                break;
            case 'assigned':
                $message = "You have been assigned to task '{$this->task->title}'.";
                break;
            default:
                $message = "Task '{$this->task->title}' status changed.";
        }

        // Log the notification (in real app, send email/push notification)
        Log::info("Notification sent to user", [
            'user_id' => $this->user->id,
            'user_email' => $this->user->email,
            'message' => $message,
            'task_id' => $this->task->id
        ]);

        // Simulate processing time
        sleep(1);
    }
}
