<?php

namespace App\Services;

use App\Mail\TaskAssignedMail;
use App\Mail\TaskCompletedMail;
use App\Models\Task;
use Illuminate\Support\Facades\Mail;

class MailService
{
    public function sendTaskAssignedEmail(Task $task): void
    {
        if ($task->assignedUser && $task->assignedUser->email) {
            Mail::to($task->assignedUser->email)
                ->queue(new TaskAssignedMail($task));
        }
    }

    public function sendTaskCompletedEmail(Task $task): void
    {
        if ($task->assignedUser && $task->assignedUser->email) {
            Mail::to($task->assignedUser->email)
                ->queue(new TaskCompletedMail($task));
        }

        // Also notify team members
        foreach ($task->team->members as $member) {
            if ($member->id !== $task->assigned_user_id) {
                Mail::to($member->email)
                    ->queue(new TaskCompletedMail($task));
            }
        }
    }
}
