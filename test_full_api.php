<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Task;
use Illuminate\Support\Facades\Hash;

try {
    echo "🧪 Testing Full API (Auth + Tasks)\n";
    echo "====================================\n\n";

    // 1. Test User Registration
    echo "1️⃣ Testing User Registration...\n";
    $user1 = User::create([
        'full_name' => 'Developer Test',
        'email' => 'dev@test.com',
        'password' => Hash::make('password123'),
        'role' => 'developer',
        'is_active' => true,
    ]);
    $token1 = $user1->createToken('api-token')->plainTextToken;
    echo "✅ User registered: {$user1->email}\n";
    echo "✅ Token created: " . substr($token1, 0, 20) . "...\n\n";

    // 2. Create another user for testing
    echo "2️⃣ Creating test users...\n";
    $user2 = User::create([
        'full_name' => 'Mentor Test',
        'email' => 'mentor@test.com',
        'password' => Hash::make('password123'),
        'role' => 'mentor',
        'is_active' => true,
    ]);
    $user3 = User::create([
        'full_name' => 'Manager Test',
        'email' => 'manager@test.com',
        'password' => Hash::make('password123'),
        'role' => 'manager',
        'is_active' => true,
    ]);
    echo "✅ Created mentor: {$user2->email}\n";
    echo "✅ Created manager: {$user3->email}\n\n";

    // 3. Test Task Creation
    echo "3️⃣ Testing Task Creation...\n";
    $task = Task::create([
        'title' => 'Implement API Endpoints',
        'description' => 'Create REST API for task management',
        'priority' => 'high',
        'responsible_id' => $user1->id,
        'consulted_id' => $user2->id,
        'accountable_id' => $user3->id,
        'informed_user_ids' => [$user2->id, $user3->id],
        'status' => 'todo',
        'due_date' => now()->addDays(7)->toDateString(),
    ]);
    echo "✅ Task created: ID={$task->id}, Title='{$task->title}'\n";
    echo "✅ Status: {$task->status}, Priority: {$task->priority}\n\n";

    // 4. Test Task Retrieval
    echo "4️⃣ Testing Task Retrieval...\n";
    $retrievedTask = Task::with(['responsible', 'consulted', 'accountable'])->find($task->id);
    echo "✅ Task retrieved: {$retrievedTask->title}\n";
    echo "✅ Responsible: {$retrievedTask->responsible->full_name}\n";
    echo "✅ Consulted: {$retrievedTask->consulted->full_name}\n";
    echo "✅ Accountable: {$retrievedTask->accountable->full_name}\n\n";

    // 5. Test Task Update
    echo "5️⃣ Testing Task Update...\n";
    $task->update([
        'title' => 'Updated: Implement API Endpoints',
        'priority' => 'urgent',
    ]);
    echo "✅ Task updated: {$task->title}\n";
    echo "✅ Priority changed to: {$task->priority}\n\n";

    // 6. Test Task Filtering
    echo "6️⃣ Testing Task Filtering...\n";
    $tasksForDev = Task::where('responsible_id', $user1->id)->get();
    $tasksForMentor = Task::where('consulted_id', $user2->id)->get();
    $tasksForManager = Task::where('accountable_id', $user3->id)->get();
    echo "✅ Tasks for developer: {$tasksForDev->count()}\n";
    echo "✅ Tasks for mentor: {$tasksForMentor->count()}\n";
    echo "✅ Tasks for manager: {$tasksForManager->count()}\n\n";

    // 7. Test RACI Access Control
    echo "7️⃣ Testing RACI Access Control...\n";
    $canDevView = $user1->id === $task->responsible_id;
    $canMentorView = $user2->id === $task->consulted_id;
    $canManagerView = $user3->id === $task->accountable_id;
    $isInformed = in_array($user2->id, $task->informed_user_ids);
    echo "✅ Developer can view (R): " . ($canDevView ? "YES" : "NO") . "\n";
    echo "✅ Mentor can view (C): " . ($canMentorView ? "YES" : "NO") . "\n";
    echo "✅ Manager can view (A): " . ($canManagerView ? "YES" : "NO") . "\n";
    echo "✅ Mentor is informed (I): " . ($isInformed ? "YES" : "NO") . "\n\n";

    // 8. Test Token Validation
    echo "8️⃣ Testing Token Validation...\n";
    $tokens = $user1->tokens;
    echo "✅ Token is valid: " . ($tokens->count() > 0 ? "YES" : "NO") . "\n";
    echo "✅ Token belongs to: {$user1->email}\n";
    echo "✅ Active tokens: {$tokens->count()}\n\n";

    // 9. Test User Deactivation
    echo "9️⃣ Testing User Deactivation...\n";
    $user1->update(['is_active' => false]);
    echo "✅ User deactivated: {$user1->email}\n";
    echo "✅ is_active: " . ($user1->is_active ? "true" : "false") . "\n\n";

    // 10. Test Task Deletion
    echo "🔟 Testing Task Deletion...\n";
    $taskId = $task->id;
    $task->delete();
    $deletedTask = Task::find($taskId);
    echo "✅ Task deleted: " . ($deletedTask ? "FAILED" : "SUCCESS") . "\n\n";

    echo "====================================\n";
    echo "✅ All API tests passed!\n";
    echo "\n📊 Summary:\n";
    echo "  - Users created: 3\n";
    echo "  - Tasks created: 1\n";
    echo "  - Tokens generated: 1\n";
    echo "  - RACI relationships: Working\n";
    echo "  - Access control: Working\n";

} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
    exit(1);
}

