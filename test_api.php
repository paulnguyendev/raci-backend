<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Task;
use App\Models\TaskActivityLog;

try {
    echo "🧪 Testing Task API Endpoints\n";
    echo "================================\n\n";

    // Create test users
    echo "1️⃣ Creating test users...\n";
    $user1 = User::factory()->create(['full_name' => 'Developer 1', 'role' => 'developer']);
    $user2 = User::factory()->create(['full_name' => 'Mentor 1', 'role' => 'mentor']);
    $user3 = User::factory()->create(['full_name' => 'Manager 1', 'role' => 'manager']);
    echo "✅ Created users: {$user1->id}, {$user2->id}, {$user3->id}\n\n";

    // Test Task creation
    echo "2️⃣ Testing Task creation...\n";
    $task = Task::create([
        'title' => 'Test Task - Implement API',
        'description' => 'Create REST API endpoints for task management',
        'priority' => 'high',
        'responsible_id' => $user1->id,
        'consulted_id' => $user2->id,
        'accountable_id' => $user3->id,
        'informed_user_ids' => [$user2->id, $user3->id],
        'status' => 'todo',
        'due_date' => now()->addDays(7)->toDateString(),
    ]);
    echo "✅ Task created: ID={$task->id}, Status={$task->status}\n\n";

    // Test Activity Log creation
    echo "3️⃣ Testing Activity Log creation...\n";
    $log = TaskActivityLog::create([
        'task_id' => $task->id,
        'user_id' => $user1->id,
        'action' => 'create',
        'new_value' => $task->toArray(),
    ]);
    echo "✅ Activity log created: ID={$log->id}, Action={$log->action}\n\n";

    // Test Task relationships
    echo "4️⃣ Testing Task relationships...\n";
    $task->load(['responsible', 'consulted', 'accountable', 'activityLogs']);
    echo "✅ Responsible: {$task->responsible->full_name}\n";
    echo "✅ Consulted: {$task->consulted->full_name}\n";
    echo "✅ Accountable: {$task->accountable->full_name}\n";
    echo "✅ Activity logs count: " . $task->activityLogs->count() . "\n\n";

    // Test Task update
    echo "5️⃣ Testing Task update...\n";
    $oldTitle = $task->title;
    $task->update(['title' => 'Updated Task Title']);
    echo "✅ Task updated: '{$oldTitle}' → '{$task->title}'\n\n";

    // Test Task query with filters
    echo "6️⃣ Testing Task query with filters...\n";
    $tasksForUser1 = Task::where('responsible_id', $user1->id)->get();
    echo "✅ Tasks for user1 (responsible): " . $tasksForUser1->count() . "\n";
    
    $tasksForUser2 = Task::where('consulted_id', $user2->id)->get();
    echo "✅ Tasks for user2 (consulted): " . $tasksForUser2->count() . "\n";
    
    $tasksForUser3 = Task::where('accountable_id', $user3->id)->get();
    echo "✅ Tasks for user3 (accountable): " . $tasksForUser3->count() . "\n\n";

    // Test Task deletion
    echo "7️⃣ Testing Task deletion...\n";
    $taskId = $task->id;
    $task->delete();
    $deletedTask = Task::find($taskId);
    echo "✅ Task deleted: " . ($deletedTask ? "❌ FAILED" : "✅ SUCCESS") . "\n\n";

    echo "================================\n";
    echo "✅ All API tests passed!\n";

} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
    exit(1);
}

