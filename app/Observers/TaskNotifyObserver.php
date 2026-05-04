<?php

namespace App\Observers;

use App\Models\Task;
use App\Services\NotificationService;

class TaskNotifyObserver
{
    public function __construct(private NotificationService $notif) {}

    public function created(Task $task): void
    {
        if ($task->assigned_to_id && $task->assigned_to_id !== $task->created_by_id) {
            $this->emitAssigned($task, (int) $task->assigned_to_id);
        }
    }

    public function updated(Task $task): void
    {
        if ($task->wasChanged('assigned_to_id') && $task->assigned_to_id && $task->assigned_to_id !== $task->created_by_id) {
            $this->emitAssigned($task, (int) $task->assigned_to_id);
        }

        if ($task->wasChanged('status')
            && $task->status === 'completed'
            && $task->getOriginal('status') !== 'completed'
            && $task->created_by_id
            && $task->created_by_id !== auth()->id()) {
            $this->emitCompleted($task);
        }
    }

    private function emitAssigned(Task $task, int $assigneeId): void
    {
        $this->notif->push(
            user:    $assigneeId,
            type:    'task.assigned',
            title:   'Task assigned to you: ' . $task->title,
            body:    'Priority: ' . ($task->priority ?? 'normal') . ($task->due_date ? ' · due ' . $task->due_date->format('Y-m-d') : ''),
            link:    route('tasks.show', $task),
            subject: $task,
        );
    }

    private function emitCompleted(Task $task): void
    {
        $this->notif->push(
            user:    (int) $task->created_by_id,
            type:    'task.completed',
            title:   'Task completed: ' . $task->title,
            body:    'Marked done ' . now()->format('Y-m-d H:i'),
            link:    route('tasks.show', $task),
            subject: $task,
        );
    }
}
