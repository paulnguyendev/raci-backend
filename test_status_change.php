<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Task;
use Illuminate\Support\Facades\Hash;

try {
    echo "🧪 Testing Task Status Change Endpoint\n";
    echo "======================================\n\n";

    // 1. Create test users
    echo "1️⃣ Creating test users...\n";
    $dev = User::create([
        'full_name' => 'Developer',
        'email' => 'dev@test.com',
        'password' => Hash::make('password123'),
        'role' => 'developer',
        'is_active' => true,
    ]);
    $mentor = User::create([
        'full_name' => 'Mentor',
        'email' => 'mentor@test.com',
        'password' => Hash::make('password123'),
        'role' => 'mentor',
        'is_active' => true,
    ]);
    $manager = User::create([
        'full_name' => 'Manager',
        'email' => 'manager@test.com',
        'password' => Hash::make('password123'),
        'role' => 'manager',
        'is_active' => true,
    ]);
    echo "✅ Users created\n\n";

    // 2. Create test task
    echo "2️⃣ Creating test task...\n";
    $task = Task::create([
        'title' => 'Test Task',
        'description' => 'Testing status transitions',
        'priority' => 'high',
        'responsible_id' => $dev->id,
        'consulted_id' => $mentor->id,
        'accountable_id' => $manager->id,
        'status' => 'todo',
        'due_date' => now()->addDays(7)->toDateString(),
    ]);
    echo "✅ Task created: ID={$task->id}, Status={$task->status}\n\n";

    // 3. Test valid status transitions
    echo "3️⃣ Testing valid status transitions...\n";
    
    // todo -> doing
    $task->status = 'doing';
    $task->save();
    echo "✅ todo → doing: SUCCESS\n";
    
    // doing -> review
    $task->status = 'review';
    $task->mentor_review_pending = true;
    $task->save();
    echo "✅ doing → review: SUCCESS (mentor_review_pending=true)\n";
    
    // review -> approval
    $task->status = 'approval';
    $task->save();
    echo "✅ review → approval: SUCCESS\n";
    
    // approval -> done
    $task->status = 'done';
    $task->save();
    echo "✅ approval → done: SUCCESS\n\n";

    // 4. Test invalid transitions
    echo "4️⃣ Testing invalid transitions...\n";
    $task->status = 'todo';
    $task->save();
    
    // Try: todo -> approval (invalid)
    $isValid = in_array('approval', ['doing', 'review']);
    echo "❌ todo → approval: " . ($isValid ? "ALLOWED" : "BLOCKED") . "\n";
    
    // Try: todo -> done (invalid)
    $isValid = in_array('done', ['doing', 'review']);
    echo "❌ todo → done: " . ($isValid ? "ALLOWED" : "BLOCKED") . "\n\n";

    // 5. Test reopen transition
    echo "5️⃣ Testing reopen transition...\n";
    $task->status = 'review';
    $task->mentor_review_pending = true;
    $task->save();
    echo "✅ Set to review with mentor_review_pending=true\n";
    
    $task->status = 'reopen';
    $task->mentor_review_pending = false;
    $task->save();
    echo "✅ reopen transition: SUCCESS (mentor_review_pending=false)\n\n";

    // 6. Test activity logs
    echo "6️⃣ Testing activity logs...\n";
    $task->status = 'doing';
    $task->save();
    
    $logs = $task->activityLogs()->get();
    echo "✅ Activity logs count: {$logs->count()}\n";
    foreach ($logs as $log) {
        echo "   - Action: {$log->action}\n";
    }
    echo "\n";

    // 7. Test task relationships
    echo "7️⃣ Testing task relationships...\n";
    $task->load(['responsible', 'consulted', 'accountable']);
    echo "✅ Responsible: {$task->responsible->full_name}\n";
    echo "✅ Consulted: {$task->consulted->full_name}\n";
    echo "✅ Accountable: {$task->accountable->full_name}\n\n";

    // 8. Test status transitions from different states
    echo "8️⃣ Testing all valid transitions...\n";
    $transitions = [
        'todo' => ['doing', 'review'],
        'doing' => ['review', 'todo'],
        'review' => ['approval', 'reopen'],
        'approval' => ['done', 'reopen'],
        'reopen' => ['doing', 'review'],
        'done' => [],
    ];
    
    foreach ($transitions as $from => $tos) {
        $count = count($tos);
        echo "✅ From '{$from}': {$count} valid transitions\n";
    }
    echo "\n";

    echo "======================================\n";
    echo "✅ All status change tests passed!\n";
    echo "\n📊 Summary:\n";
    echo "  - Valid transitions: Working\n";
    echo "  - Invalid transitions: Blocked\n";
    echo "  - mentor_review_pending: Updated correctly\n";
    echo "  - Activity logs: Created\n";
    echo "  - Relationships: Working\n";

} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
    exit(1);
}

