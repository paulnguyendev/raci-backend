<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskComment;
use App\Services\FileManagementService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    /**
     * Display a listing of comments for a task.
     */
    public function index(Task $task): JsonResponse
    {
        // Check authorization
        $this->authorize('view', $task);

        $comments = $task->comments()
            ->with('user', 'recordedBy')
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($comments);
    }

    /**
     * Store a newly created comment in storage.
     */
    public function store(StoreCommentRequest $request, Task $task, FileManagementService $fileService): JsonResponse
    {
        // Check authorization
        $this->authorize('view', $task);

        $validated = $request->validated();

        // Handle internal vs external comments
        if ($validated['source'] === 'internal') {
            $validated['user_id'] = $request->user()->id;
            $validated['recorded_by'] = null;
            $validated['external_meta'] = null;
        } else {
            // External comment
            $validated['user_id'] = null;
            $validated['recorded_by'] = $validated['recorded_by'] ?? $request->user()->id;
        }

        // Handle file uploads if present
        $attachments = [];
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                // Validate file
                $validationErrors = $fileService->validateFile(
                    $file,
                    FileManagementService::MAX_FILES_PER_COMMENT,
                    count($attachments)
                );

                if (empty($validationErrors)) {
                    // Store file
                    $fileMetadata = $fileService->storeFile(
                        $file,
                        'comments',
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

        $comment = $task->comments()->create($validated);

        // Create activity log
        TaskActivityLog::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'action' => 'comment',
            'new_value' => $comment->toArray(),
        ]);

        // Send notification
        NotificationService::commentAdded($task, $comment, $request->user()->full_name);

        return response()->json(
            $comment->load('user', 'recordedBy'),
            201
        );
    }

    /**
     * Display the specified comment.
     */
    public function show(Task $task, TaskComment $comment): JsonResponse
    {
        $this->authorize('view', $task);

        if ($comment->task_id !== $task->id) {
            return response()->json(['message' => 'Comment not found'], 404);
        }

        return response()->json($comment->load('user', 'recordedBy'));
    }

    /**
     * Remove the specified comment from storage.
     */
    public function destroy(Task $task, TaskComment $comment, Request $request): JsonResponse
    {
        $this->authorize('view', $task);

        if ($comment->task_id !== $task->id) {
            return response()->json(['message' => 'Comment not found'], 404);
        }

        // Only allow deletion by comment author or task responsible
        if ($request->user()->id !== $comment->user_id && $request->user()->id !== $task->responsible_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $comment->delete();

        return response()->json(null, 204);
    }
}
