<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    /**
     * Create a notification for a user
     */
    public static function notify(
        User|int $user,
        string $subject,
        string $body,
        string $channel = 'in_app',
        ?string $linkUrl = null,
        ?array $data = null
    ): Notification {
        $userId = $user instanceof User ? $user->id : $user;

        return Notification::create([
            'user_id' => $userId,
            'channel' => $channel,
            'subject' => $subject,
            'body' => $body,
            'link_url' => $linkUrl,
            'data' => $data,
            'is_read' => false,
        ]);
    }

    /**
     * Create notifications for multiple users
     */
    public static function notifyMultiple(
        array $users,
        string $subject,
        string $body,
        string $channel = 'in_app',
        ?string $linkUrl = null,
        ?array $data = null
    ): array {
        $notifications = [];

        foreach ($users as $user) {
            $notifications[] = self::notify(
                $user,
                $subject,
                $body,
                $channel,
                $linkUrl,
                $data
            );
        }

        return $notifications;
    }

    /**
     * Task created notification
     */
    public static function taskCreated($task, $creator): void
    {
        self::notify(
            $task->responsible_id,
            'New Task Assigned',
            "You have been assigned a new task: {$task->title}",
            'in_app',
            "/tasks/{$task->id}",
            ['task_id' => $task->id, 'action' => 'task_created']
        );

        // Notify informed users
        if ($task->informed_user_ids && count($task->informed_user_ids) > 0) {
            self::notifyMultiple(
                $task->informed_user_ids,
                'Task Created',
                "A new task has been created: {$task->title}",
                'in_app',
                "/tasks/{$task->id}",
                ['task_id' => $task->id, 'action' => 'task_created']
            );
        }
    }

    /**
     * Task updated notification
     */
    public static function taskUpdated($task, $oldValues): void
    {
        $changes = [];
        $newValues = $task->toArray();

        // Check what changed
        if ($oldValues['title'] !== $newValues['title']) {
            $changes[] = "Title changed";
        }
        if ($oldValues['due_date'] !== $newValues['due_date']) {
            $changes[] = "Due date changed";
        }
        if ($oldValues['priority'] !== $newValues['priority']) {
            $changes[] = "Priority changed";
        }

        if (empty($changes)) {
            return;
        }

        $changeText = implode(', ', $changes);

        // Notify responsible user
        self::notify(
            $task->responsible_id,
            'Task Updated',
            "Task '{$task->title}' has been updated: {$changeText}",
            'in_app',
            "/tasks/{$task->id}",
            ['task_id' => $task->id, 'action' => 'task_updated', 'changes' => $changes]
        );

        // Notify mentor if assigned
        if ($task->consulted_id) {
            self::notify(
                $task->consulted_id,
                'Task Updated',
                "Task '{$task->title}' has been updated: {$changeText}",
                'in_app',
                "/tasks/{$task->id}",
                ['task_id' => $task->id, 'action' => 'task_updated', 'changes' => $changes]
            );
        }
    }

    /**
     * Task status changed notification
     */
    public static function taskStatusChanged($task, $oldStatus, $newStatus): void
    {
        $statusLabels = [
            'todo' => 'To Do',
            'doing' => 'In Progress',
            'review' => 'Under Review',
            'approval' => 'Awaiting Approval',
            'reopen' => 'Reopened',
            'done' => 'Completed',
        ];

        $oldStatusLabel = $statusLabels[$oldStatus] ?? $oldStatus;
        $newStatusLabel = $statusLabels[$newStatus] ?? $newStatus;

        // Notify responsible user
        self::notify(
            $task->responsible_id,
            'Task Status Changed',
            "Task '{$task->title}' status changed from {$oldStatusLabel} to {$newStatusLabel}",
            'in_app',
            "/tasks/{$task->id}",
            ['task_id' => $task->id, 'action' => 'status_changed', 'old_status' => $oldStatus, 'new_status' => $newStatus]
        );

        // Notify mentor if assigned
        if ($task->consulted_id) {
            self::notify(
                $task->consulted_id,
                'Task Status Changed',
                "Task '{$task->title}' status changed to {$newStatusLabel}",
                'in_app',
                "/tasks/{$task->id}",
                ['task_id' => $task->id, 'action' => 'status_changed', 'new_status' => $newStatus]
            );
        }

        // Notify accountable user if assigned
        if ($task->accountable_id) {
            self::notify(
                $task->accountable_id,
                'Task Status Changed',
                "Task '{$task->title}' status changed to {$newStatusLabel}",
                'in_app',
                "/tasks/{$task->id}",
                ['task_id' => $task->id, 'action' => 'status_changed', 'new_status' => $newStatus]
            );
        }
    }

    /**
     * Mentor review notification
     */
    public static function mentorReview($task, $action, $mentorName): void
    {
        $actionLabels = [
            'approve' => 'approved',
            'request_fix' => 'requested changes for',
            'bypass' => 'bypassed review for',
        ];

        $actionLabel = $actionLabels[$action] ?? $action;

        self::notify(
            $task->responsible_id,
            'Mentor Review',
            "{$mentorName} {$actionLabel} your task: {$task->title}",
            'in_app',
            "/tasks/{$task->id}",
            ['task_id' => $task->id, 'action' => 'mentor_review', 'review_action' => $action]
        );
    }

    /**
     * Comment added notification
     */
    public static function commentAdded($task, $comment, $commenterName): void
    {
        // Notify responsible user
        if ($task->responsible_id !== $comment->user_id) {
            self::notify(
                $task->responsible_id,
                'New Comment',
                "{$commenterName} commented on task: {$task->title}",
                'in_app',
                "/tasks/{$task->id}",
                ['task_id' => $task->id, 'action' => 'comment_added', 'comment_id' => $comment->id]
            );
        }

        // Notify mentor if assigned
        if ($task->consulted_id && $task->consulted_id !== $comment->user_id) {
            self::notify(
                $task->consulted_id,
                'New Comment',
                "{$commenterName} commented on task: {$task->title}",
                'in_app',
                "/tasks/{$task->id}",
                ['task_id' => $task->id, 'action' => 'comment_added', 'comment_id' => $comment->id]
            );
        }

        // Notify accountable user if assigned
        if ($task->accountable_id && $task->accountable_id !== $comment->user_id) {
            self::notify(
                $task->accountable_id,
                'New Comment',
                "{$commenterName} commented on task: {$task->title}",
                'in_app',
                "/tasks/{$task->id}",
                ['task_id' => $task->id, 'action' => 'comment_added', 'comment_id' => $comment->id]
            );
        }
    }
}

