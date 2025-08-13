<?php

namespace App\Listeners;

use App\Events\TaskAssigned;
use App\Services\MailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendTaskAssignedEmail implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        private MailService $mailService
    ) {}

    /**
     * Handle the event.
     */
    public function handle(TaskAssigned $event): void
    {
        $this->mailService->sendTaskAssignedEmail($event->task);
    }
}
