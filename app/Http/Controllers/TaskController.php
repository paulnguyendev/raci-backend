<?php

namespace App\Http\Controllers;

use App\Events\TaskStatusChanged;
use App\Http\Requests\ReviewTaskRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskComment;
use App\Services\FileManagementService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * Display a listing of the resource with filters.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Start query with RACI access control
        // User can see tasks if they are: responsible, consulted, accountable, or creator
        $query = Task::query()
            ->where('responsible_id', $user->id)
            ->orWhere('consulted_id', $user->id)
            ->orWhere('accountable_id', $user->id)
            ->orWhere('created_by', $user->id);

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->has('mentor_id')) {
            $query->where('consulted_id', $request->mentor_id);
        }

        if ($request->has('due_from')) {
            $query->whereDate('due_date', '>=', $request->due_from);
        }

        if ($request->has('due_to')) {
            $query->whereDate('due_date', '<=', $request->due_to);
        }

        if ($request->has('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'ilike', "%{$keyword}%")
                  ->orWhere('description', 'ilike', "%{$keyword}%");
            });
        }

        $tasks = $query->with(['responsible', 'consulted', 'accountable', 'createdBy', 'comments.user'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json($tasks);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTaskRequest $request, FileManagementService $fileService): JsonResponse
    {
        $validated = $request->validated();

        // Handle file uploads if present
        $attachments = [];
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                // Validate file
                $validationErrors = $fileService->validateFile(
                    $file,
                    FileManagementService::MAX_FILES_PER_TASK,
                    count($attachments)
                );

                if (empty($validationErrors)) {
                    // Store file
                    $fileMetadata = $fileService->storeFile(
                        $file,
                        'tasks',
                        $request->user()->id
                    );
                    $attachments[] = $fileMetadata;
                }
            }
        }

        if (!empty($attachments)) {
            // Add public URLs to attachments
            $attachments = array_map(function ($attachment) use ($fileService) {
                $attachment['url'] = $fileService->getPublicUrl($attachment['path']);
                return $attachment;
            }, $attachments);
            $validated['attachments'] = $attachments;
        }

        $task = Task::create([
            ...$validated,
            'status' => 'todo',
            'created_by' => $request->user()->id,
        ]);

        // Create activity log
        TaskActivityLog::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'action' => 'create',
            'new_value' => $task->toArray(),
        ]);

        // Send notification
        NotificationService::taskCreated($task, $request->user());

        return response()->json($task->load(['responsible', 'consulted', 'accountable', 'createdBy']), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Task $task, FileManagementService $fileService): JsonResponse
    {
        $this->authorize('view', $task);

        $task->load([
            'responsible',
            'consulted',
            'accountable',
            'accountableContact',
            'createdBy',
            'comments.user',
            'activityLogs.user'
        ]);

        // Add informed users to response
        $taskArray = $task->toArray();
        $taskArray['informed_users'] = $task->informedUsers();

        // Add public URLs to attachments
        if (!empty($taskArray['attachments'])) {
            $taskArray['attachments'] = array_map(function ($attachment) use ($fileService) {
                $attachment['url'] = $fileService->getPublicUrl($attachment['path']);
                return $attachment;
            }, $taskArray['attachments']);
        }

        return response()->json($taskArray);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTaskRequest $request, Task $task, FileManagementService $fileService): JsonResponse
    {
        $this->authorize('update', $task);

        $validated = $request->validated();
        $oldValues = $task->toArray();

        // Handle file uploads if present
        $attachments = $task->attachments ?? [];
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                // Validate file
                $validationErrors = $fileService->validateFile(
                    $file,
                    FileManagementService::MAX_FILES_PER_TASK,
                    count($attachments)
                );

                if (empty($validationErrors)) {
                    // Store file
                    $fileMetadata = $fileService->storeFile(
                        $file,
                        'tasks',
                        $request->user()->id
                    );
                    $attachments[] = $fileMetadata;
                }
            }
        }

        if (!empty($attachments)) {
            $validated['attachments'] = $attachments;
        }

        $task->update($validated);

        // Create activity log for changes
        TaskActivityLog::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'action' => 'update',
            'old_value' => $oldValues,
            'new_value' => $task->toArray(),
        ]);

        // Send notification
        NotificationService::taskUpdated($task, $oldValues);

        return response()->json($task->load(['responsible', 'consulted', 'accountable', 'createdBy']));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Task $task, Request $request): JsonResponse
    {
        $this->authorize('delete', $task);

        $task->delete();

        return response()->json(null, 204);
    }

    /**
     * Update task status with validation and broadcasting.
     */
    public function setStatus(UpdateTaskStatusRequest $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $oldStatus = $task->status;
        $newStatus = $request->status;

        // Validate status transition
        if (!$this->isValidStatusTransition($oldStatus, $newStatus)) {
            return response()->json([
                'message' => "Cannot transition from {$oldStatus} to {$newStatus}",
            ], 422);
        }

        // Update mentor_review_pending based on status
        if ($newStatus === 'review') {
            $task->mentor_review_pending = true;
        } elseif ($newStatus === 'reopen') {
            $task->mentor_review_pending = false;
        }

        $task->status = $newStatus;
        $task->save();

        // Create comment if provided
        if ($request->filled('comment')) {
            TaskComment::create([
                'task_id' => $task->id,
                'user_id' => $request->user()->id,
                'content' => $request->comment,
                'type' => 'note',
                'source' => 'internal',
            ]);
        }

        // Create activity log
        TaskActivityLog::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'action' => 'status_change',
            'old_value' => ['status' => $oldStatus],
            'new_value' => ['status' => $newStatus],
        ]);

        // Send notification
        NotificationService::taskStatusChanged($task, $oldStatus, $newStatus);

        // Broadcast status change event
        TaskStatusChanged::dispatch($task);

        return response()->json($task->load(['responsible', 'consulted', 'accountable', 'createdBy', 'comments.user']));
    }

    /**
     * Validate status transition.
     */
    private function isValidStatusTransition(string $from, string $to): bool
    {
        $validTransitions = [
            'todo' => ['doing', 'review'],
            'doing' => ['review', 'todo'],
            'review' => ['approval', 'reopen'],
            'approval' => ['done', 'reopen'],
            'reopen' => ['doing', 'review'],
            'done' => [],
        ];

        return isset($validTransitions[$from]) && in_array($to, $validTransitions[$from]);
    }

    /**
     * Submit mentor review for a task.
     */
    public function review(ReviewTaskRequest $request, Task $task, FileManagementService $fileService): JsonResponse
    {
        // Only mentor (consulted user) can review
        if ($request->user()->id !== $task->consulted_id) {
            return response()->json(['message' => 'Only the assigned mentor can review this task'], 403);
        }

        // Task must be in review status
        if ($task->status !== 'review') {
            return response()->json(['message' => 'Task must be in review status'], 422);
        }

        $validated = $request->validated();
        $action = $validated['action'];
        $oldStatus = $task->status;

        // Handle file uploads if present
        $attachments = [];
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                // Validate file
                $validationErrors = $fileService->validateFile(
                    $file,
                    FileManagementService::MAX_FILES_PER_TASK,
                    count($attachments)
                );

                if (empty($validationErrors)) {
                    // Store file
                    $fileMetadata = $fileService->storeFile(
                        $file,
                        'tasks',
                        $request->user()->id
                    );
                    $attachments[] = $fileMetadata;
                }
            }
        }

        // Handle different review actions
        match ($action) {
            'approve' => $this->handleApprove($task, $validated, $request, $attachments),
            'request_fix' => $this->handleRequestFix($task, $validated, $request, $attachments),
            'bypass' => $this->handleBypass($task, $validated, $request, $attachments),
        };

        // Create activity log
        TaskActivityLog::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'action' => $action === 'bypass' ? 'auto_approve_review' : $action,
            'old_value' => ['status' => $oldStatus],
            'new_value' => ['status' => $task->status, 'mentor_review_pending' => $task->mentor_review_pending],
        ]);

        // Send notification
        NotificationService::mentorReview($task, $action, $request->user()->full_name);

        // Reload task with fresh comments
        $task->refresh();
        return response()->json($task->load(['responsible', 'consulted', 'accountable', 'comments.user']));
    }

    /**
     * Handle approve action.
     */
    private function handleApprove(Task $task, array $validated, Request $request, array $attachments = []): void
    {
        $task->status = 'approval';
        $task->mentor_review_pending = false;
        $task->save();

        // Create mentor comment
        $comment = TaskComment::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'content' => $validated['mentor_comment'],
            'type' => 'feedback',
            'source' => 'internal',
        ]);

        // Attach files if provided
        if (!empty($attachments)) {
            $comment->update(['external_meta' => ['attachments' => $attachments]]);
        }
    }

    /**
     * Handle request fix action.
     */
    private function handleRequestFix(Task $task, array $validated, Request $request, array $attachments = []): void
    {
        $task->status = 'reopen';
        $task->mentor_review_pending = false;
        $task->save();

        // Create mentor comment with feedback
        $comment = TaskComment::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'content' => $validated['mentor_comment'],
            'type' => 'feedback',
            'source' => 'internal',
        ]);

        // Attach files if provided
        if (!empty($attachments)) {
            $comment->update(['external_meta' => ['attachments' => $attachments]]);
        }
    }

    /**
     * Handle bypass action.
     */
    private function handleBypass(Task $task, array $validated, Request $request, array $attachments = []): void
    {
        $task->status = 'approval';
        $task->mentor_review_pending = true;
        $task->save();

        // Create mentor comment with bypass reason
        $bypassReason = $validated['bypass_reason'] ?? '';
        $content = "Review bypassed. Reason: {$bypassReason}\n\nMentor comment: {$validated['mentor_comment']}";

        $comment = TaskComment::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'content' => $content,
            'type' => 'system',
            'source' => 'internal',
        ]);

        // Attach files if provided
        if (!empty($attachments)) {
            $comment->update(['external_meta' => ['attachments' => $attachments]]);
        }
    }
}
