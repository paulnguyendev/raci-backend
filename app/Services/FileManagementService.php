<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileManagementService
{
    // Configuration constants
    const STORAGE_DISK = 'local';
    const TASK_FILES_PATH = 'task-files';
    const TASKS_SUBDIR = 'tasks';
    const COMMENTS_SUBDIR = 'comments';
    const REVIEWS_SUBDIR = 'reviews';
    
    // File validation constants
    const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB
    const MAX_FILES_PER_TASK = 5;
    const MAX_FILES_PER_COMMENT = 3;
    const MAX_FILES_PER_REVIEW = 3;
    
    // Allowed file types
    const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 
        'jpg', 'jpeg', 'png', 'gif', 'txt', 'zip'
    ];
    
    const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'image/jpeg',
        'image/png',
        'image/gif',
        'text/plain',
        'application/zip',
    ];

    /**
     * Validate file before upload
     */
    public function validateFile(UploadedFile $file, int $maxFiles = self::MAX_FILES_PER_TASK, int $currentFileCount = 0): array
    {
        $errors = [];

        // Check file size
        if ($file->getSize() > self::MAX_FILE_SIZE) {
            $errors[] = "File size exceeds maximum of 5MB";
        }

        // Check file extension
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, self::ALLOWED_EXTENSIONS)) {
            $errors[] = "File type '{$extension}' is not allowed";
        }

        // Check MIME type
        if (!in_array($file->getMimeType(), self::ALLOWED_MIME_TYPES)) {
            $errors[] = "File MIME type is not allowed";
        }

        // Check file count
        if ($currentFileCount >= $maxFiles) {
            $errors[] = "Maximum number of files ({$maxFiles}) exceeded";
        }

        return $errors;
    }

    /**
     * Store file and return metadata
     */
    public function storeFile(UploadedFile $file, string $type = 'tasks', int $userId = null): array
    {
        // Generate unique filename
        $filename = Str::uuid() . '.' . strtolower($file->getClientOriginalExtension());
        
        // Determine storage path
        $path = $this->getStoragePath($type);
        
        // Store file
        $storagePath = Storage::disk(self::STORAGE_DISK)->putFileAs(
            $path,
            $file,
            $filename
        );

        // Return file metadata
        return [
            'id' => Str::uuid(),
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'path' => $storagePath,
            'uploaded_by' => $userId,
            'uploaded_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Get storage path for file type
     */
    private function getStoragePath(string $type = 'tasks'): string
    {
        $subdir = match($type) {
            'comments' => self::COMMENTS_SUBDIR,
            'reviews' => self::REVIEWS_SUBDIR,
            default => self::TASKS_SUBDIR,
        };

        return self::TASK_FILES_PATH . '/' . $subdir;
    }

    /**
     * Delete file
     */
    public function deleteFile(string $path): bool
    {
        return Storage::disk(self::STORAGE_DISK)->delete($path);
    }

    /**
     * Get file content
     */
    public function getFile(string $path)
    {
        if (!Storage::disk(self::STORAGE_DISK)->exists($path)) {
            return null;
        }

        return Storage::disk(self::STORAGE_DISK)->get($path);
    }

    /**
     * Check if file exists
     */
    public function fileExists(string $path): bool
    {
        return Storage::disk(self::STORAGE_DISK)->exists($path);
    }

    /**
     * Get file download response
     */
    public function downloadFile(string $path, string $originalName)
    {
        if (!$this->fileExists($path)) {
            return null;
        }

        return Storage::disk(self::STORAGE_DISK)->download($path, $originalName);
    }

    /**
     * Delete multiple files
     */
    public function deleteFiles(array $paths): bool
    {
        return Storage::disk(self::STORAGE_DISK)->delete($paths);
    }

    /**
     * Get public URL for file
     */
    public function getPublicUrl(string $path): string
    {
        // Path already contains 'task-files/tasks/...' or 'task-files/comments/...'
        // Return full URL with APP_URL
        return config('app.url') . '/' . $path;
    }
}

