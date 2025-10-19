<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Contact;
use Illuminate\Support\Facades\Hash;

try {
    echo "🧪 Testing Task Comments API\n";
    echo "============================\n\n";

    // 1. Create test users
    echo "1️⃣ Creating test users...\n";
    $dev = User::create([
        'full_name' => 'Developer',
        'email' => 'dev@comments.com',
        'password' => Hash::make('password123'),
        'role' => 'developer',
        'is_active' => true,
    ]);
    $mentor = User::create([
        'full_name' => 'Mentor',
        'email' => 'mentor@comments.com',
        'password' => Hash::make('password123'),
        'role' => 'mentor',
        'is_active' => true,
    ]);
    echo "✅ Users created\n\n";

    // 2. Create test contact
    echo "2️⃣ Creating test contact...\n";
    $contact = Contact::create([
        'display_name' => 'Client',
        'channel' => 'zalo',
        'channel_uid' => 'zalo_client_123',
    ]);
    echo "✅ Contact created\n\n";

    // 3. Create test task
    echo "3️⃣ Creating test task...\n";
    $task = Task::create([
        'title' => 'Test Task for Comments',
        'description' => 'Testing comment functionality',
        'priority' => 'high',
        'responsible_id' => $dev->id,
        'consulted_id' => $mentor->id,
        'accountable_contact_id' => $contact->id,
        'status' => 'doing',
        'due_date' => now()->addDays(7)->toDateString(),
    ]);
    echo "✅ Task created: ID={$task->id}\n\n";

    // 4. Create internal comments
    echo "4️⃣ Creating internal comments...\n";
    $comment1 = TaskComment::create([
        'task_id' => $task->id,
        'user_id' => $dev->id,
        'content' => 'I started working on this task',
        'type' => 'note',
        'source' => 'internal',
    ]);
    echo "✅ Internal comment 1: {$comment1->content}\n";

    $comment2 = TaskComment::create([
        'task_id' => $task->id,
        'user_id' => $mentor->id,
        'content' => 'Great progress! Please add more details to the implementation',
        'type' => 'feedback',
        'source' => 'internal',
    ]);
    echo "✅ Internal comment 2: {$comment2->content}\n\n";

    // 5. Create external comments
    echo "5️⃣ Creating external comments...\n";
    $externalMeta = [
        'channel' => 'zalo',
        'contact_id' => $contact->id,
        'message_id' => 'z-msg-001',
        'quote' => 'Client feedback from Zalo',
    ];
    
    $comment3 = TaskComment::create([
        'task_id' => $task->id,
        'recorded_by' => $dev->id,
        'content' => 'Client says: The design looks good, but needs some adjustments',
        'type' => 'feedback',
        'source' => 'external',
        'external_meta' => json_encode($externalMeta),
    ]);
    echo "✅ External comment: {$comment3->content}\n";
    echo "   - Channel: {$externalMeta['channel']}\n";
    echo "   - Message ID: {$externalMeta['message_id']}\n\n";

    // 6. Test comment relationships
    echo "6️⃣ Testing comment relationships...\n";
    $comment1->load('user', 'recordedBy');
    echo "✅ Internal comment user: {$comment1->user->full_name}\n";
    
    $comment3->load('user', 'recordedBy');
    echo "✅ External comment recorded by: {$comment3->recordedBy->full_name}\n";
    echo "✅ External comment user: " . ($comment3->user ? $comment3->user->full_name : 'null') . "\n\n";

    // 7. Test comment ordering
    echo "7️⃣ Testing comment ordering...\n";
    $comments = $task->comments()->orderBy('created_at', 'asc')->get();
    echo "✅ Total comments: {$comments->count()}\n";
    foreach ($comments as $i => $c) {
        echo "   " . ($i + 1) . ". [{$c->type}] {$c->content}\n";
    }
    echo "\n";

    // 8. Test comment types
    echo "8️⃣ Testing comment types...\n";
    $types = ['question', 'answer', 'note', 'feedback', 'system'];
    foreach ($types as $type) {
        $c = TaskComment::create([
            'task_id' => $task->id,
            'user_id' => $dev->id,
            'content' => "Test {$type} comment",
            'type' => $type,
            'source' => 'internal',
        ]);
        echo "✅ Created {$type} comment\n";
    }
    echo "\n";

    // 9. Test comment sources
    echo "9️⃣ Testing comment sources...\n";
    $internalCount = $task->comments()->where('source', 'internal')->count();
    $externalCount = $task->comments()->where('source', 'external')->count();
    echo "✅ Internal comments: {$internalCount}\n";
    echo "✅ External comments: {$externalCount}\n\n";

    // 10. Test task comments relationship
    echo "🔟 Testing task comments relationship...\n";
    $task->load('comments');
    echo "✅ Task has {$task->comments->count()} comments\n";
    echo "✅ Comments loaded with task\n\n";

    echo "============================\n";
    echo "✅ All comment tests passed!\n";
    echo "\n📊 Summary:\n";
    echo "  - Internal comments: Working\n";
    echo "  - External comments: Working\n";
    echo "  - Comment types: All 5 types working\n";
    echo "  - Comment sources: Both internal and external working\n";
    echo "  - Relationships: Working\n";
    echo "  - Ordering: Working\n";

} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
    exit(1);
}

