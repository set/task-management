<?php

namespace App\Listeners;

use App\Events\TaskCompleted;
use App\Services\MailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendTaskCompletedEmail implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        private MailService $mailService
    ) {}

    /**
     * Handle the event.
     */
    public function handle(TaskCompleted $event): void
    {
        $this->mailService->sendTaskCompletedEmail($event->task);
    }
}
