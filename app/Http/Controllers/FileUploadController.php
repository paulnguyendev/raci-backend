<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskComment;
use App\Services\FileManagementService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FileUploadController extends Controller
{
    protected FileManagementService $fileService;

    public function __construct(FileManagementService $fileService)
    {
        $this->fileService = $fileService;
    }

    /**
     * Upload attachments for a task
     */
    public function uploadTaskAttachments(Request $request, Task $task): JsonResponse
    {
        // Check authorization - user must be a participant in the task
        if (!$this->isTaskParticipant($task, $request->user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'files' => 'required|array',
            'files.*' => 'file|required',
        ]);

        $uploadedFiles = [];
        $errors = [];
        $currentAttachments = $task->attachments ?? [];
        $currentFileCount = count($currentAttachments);

        foreach ($request->file('files') as $file) {
            // Validate file
            $validationErrors = $this->fileService->validateFile(
                $file,
                FileManagementService::MAX_FILES_PER_TASK,
                $currentFileCount
            );

            if (!empty($validationErrors)) {
                $errors[] = [
                    'filename' => $file->getClientOriginalName(),
                    'errors' => $validationErrors,
                ];
                continue;
            }

            // Store file
            $fileMetadata = $this->fileService->storeFile(
                $file,
                'tasks',
                $request->user()->id
            );

            $uploadedFiles[] = $fileMetadata;
            $currentFileCount++;
        }

        // Update task attachments
        if (!empty($uploadedFiles)) {
            $task->attachments = array_merge($currentAttachments, $uploadedFiles);
            $task->save();
        }

        return response()->json([
            'uploaded' => $uploadedFiles,
            'errors' => $errors,
            'total_files' => count($task->attachments ?? []),
        ], 201);
    }

    /**
     * Upload attachments for a comment
     */
    public function uploadCommentAttachments(Request $request, Task $task, TaskComment $comment): JsonResponse
    {
        // Check authorization
        if ($comment->task_id !== $task->id) {
            return response()->json(['error' => 'Comment not found'], 404);
        }

        if (!$this->isTaskParticipant($task, $request->user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'files' => 'required|array',
            'files.*' => 'file|required',
        ]);

        $uploadedFiles = [];
        $errors = [];
        $currentAttachments = $comment->attachments ?? [];
        $currentFileCount = count($currentAttachments);

        foreach ($request->file('files') as $file) {
            // Validate file
            $validationErrors = $this->fileService->validateFile(
                $file,
                FileManagementService::MAX_FILES_PER_COMMENT,
                $currentFileCount
            );

            if (!empty($validationErrors)) {
                $errors[] = [
                    'filename' => $file->getClientOriginalName(),
                    'errors' => $validationErrors,
                ];
                continue;
            }

            // Store file
            $fileMetadata = $this->fileService->storeFile(
                $file,
                'comments',
                $request->user()->id
            );

            $uploadedFiles[] = $fileMetadata;
            $currentFileCount++;
        }

        // Update comment attachments
        if (!empty($uploadedFiles)) {
            $comment->attachments = array_merge($currentAttachments, $uploadedFiles);
            $comment->save();
        }

        return response()->json([
            'uploaded' => $uploadedFiles,
            'errors' => $errors,
            'total_files' => count($comment->attachments ?? []),
        ], 201);
    }

    /**
     * Download a file from task
     */
    public function downloadFile(Request $request, Task $task, string $fileId): BinaryFileResponse|JsonResponse
    {
        // Check authorization
        if (!$this->isTaskParticipant($task, $request->user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Find file in task attachments
        $attachments = $task->attachments ?? [];
        $file = collect($attachments)->firstWhere('id', $fileId);

        if (!$file) {
            return response()->json(['error' => 'File not found'], 404);
        }

        // Check if file exists
        if (!$this->fileService->fileExists($file['path'])) {
            return response()->json(['error' => 'File not found on storage'], 404);
        }

        return response()->download(
            storage_path('app/' . $file['path']),
            $file['original_name']
        );
    }

    /**
     * Download a file from comment
     */
    public function downloadCommentFile(Request $request, Task $task, TaskComment $comment, string $fileId): BinaryFileResponse|JsonResponse
    {
        // Check authorization
        if ($comment->task_id !== $task->id) {
            return response()->json(['error' => 'Comment not found'], 404);
        }

        if (!$this->isTaskParticipant($task, $request->user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Find file in comment attachments
        $attachments = $comment->attachments ?? [];
        $file = collect($attachments)->firstWhere('id', $fileId);

        if (!$file) {
            return response()->json(['error' => 'File not found'], 404);
        }

        // Check if file exists
        if (!$this->fileService->fileExists($file['path'])) {
            return response()->json(['error' => 'File not found on storage'], 404);
        }

        return response()->download(
            storage_path('app/' . $file['path']),
            $file['original_name']
        );
    }

    /**
     * Preview a file from task (inline display, not download)
     */
    public function previewFile(Request $request, Task $task, string $fileId): BinaryFileResponse|JsonResponse
    {
        // Check authorization
        if (!$this->isTaskParticipant($task, $request->user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Find file in task attachments
        $attachments = $task->attachments ?? [];
        $file = collect($attachments)->firstWhere('id', $fileId);

        if (!$file) {
            return response()->json(['error' => 'File not found'], 404);
        }

        // Check if file exists
        if (!$this->fileService->fileExists($file['path'])) {
            return response()->json(['error' => 'File not found on storage'], 404);
        }

        $filePath = storage_path('app/' . $file['path']);
        $mimeType = $file['mime_type'] ?? 'application/octet-stream';

        return response()->file(
            $filePath,
            ['Content-Type' => $mimeType]
        );
    }

    /**
     * Preview a file from comment (inline display, not download)
     */
    public function previewCommentFile(Request $request, Task $task, TaskComment $comment, string $fileId): BinaryFileResponse|JsonResponse
    {
        // Check authorization
        if ($comment->task_id !== $task->id) {
            return response()->json(['error' => 'Comment not found'], 404);
        }

        if (!$this->isTaskParticipant($task, $request->user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Find file in comment attachments
        $attachments = $comment->attachments ?? [];
        $file = collect($attachments)->firstWhere('id', $fileId);

        if (!$file) {
            return response()->json(['error' => 'File not found'], 404);
        }

        // Check if file exists
        if (!$this->fileService->fileExists($file['path'])) {
            return response()->json(['error' => 'File not found on storage'], 404);
        }

        $filePath = storage_path('app/' . $file['path']);
        $mimeType = $file['mime_type'] ?? 'application/octet-stream';

        return response()->file(
            $filePath,
            ['Content-Type' => $mimeType]
        );
    }

    /**
     * Delete a file from task
     */
    public function deleteTaskFile(Request $request, Task $task, string $fileId): JsonResponse
    {
        // Check authorization - only uploader or task creator can delete
        if (!$this->canDeleteFile($task, $request->user(), $fileId)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $attachments = $task->attachments ?? [];
        $fileIndex = null;
        $file = null;

        foreach ($attachments as $index => $attachment) {
            if ($attachment['id'] === $fileId) {
                $fileIndex = $index;
                $file = $attachment;
                break;
            }
        }

        if ($fileIndex === null) {
            return response()->json(['error' => 'File not found'], 404);
        }

        // Delete file from storage
        $this->fileService->deleteFile($file['path']);

        // Remove from attachments
        unset($attachments[$fileIndex]);
        $task->attachments = array_values($attachments);
        $task->save();

        return response()->json(['message' => 'File deleted successfully']);
    }

    /**
     * Check if user is a task participant
     */
    private function isTaskParticipant(Task $task, $user): bool
    {
        return $task->responsible_id === $user->id ||
               $task->consulted_id === $user->id ||
               $task->accountable_id === $user->id;
    }

    /**
     * Check if user can delete file
     */
    private function canDeleteFile(Task $task, $user, string $fileId): bool
    {
        $attachments = $task->attachments ?? [];
        $file = collect($attachments)->firstWhere('id', $fileId);

        if (!$file) {
            return false;
        }

        // File uploader or task responsible can delete
        return $file['uploaded_by'] === $user->id || $task->responsible_id === $user->id;
    }
}

