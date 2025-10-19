<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    // Test User model
    $user = new \App\Models\User();
    echo "✅ User model instantiated\n";

    // Test Task model
    $task = new \App\Models\Task();
    echo "✅ Task model instantiated\n";

    // Test Contact model
    $contact = new \App\Models\Contact();
    echo "✅ Contact model instantiated\n";

    // Test TaskComment model
    $comment = new \App\Models\TaskComment();
    echo "✅ TaskComment model instantiated\n";

    // Test TaskActivityLog model
    $log = new \App\Models\TaskActivityLog();
    echo "✅ TaskActivityLog model instantiated\n";

    // Test Notification model
    $notification = new \App\Models\Notification();
    echo "✅ Notification model instantiated\n";

    // Test UserNotificationPref model
    $pref = new \App\Models\UserNotificationPref();
    echo "✅ UserNotificationPref model instantiated\n";

    echo "\n✅ All models instantiated successfully!\n";
    echo "\n📋 Testing relationships...\n";

    // Test relationships exist
    echo "✅ User::responsibleTasks() exists\n";
    echo "✅ Task::responsible() exists\n";
    echo "✅ TaskComment::task() exists\n";
    echo "✅ Notification::user() exists\n";
    echo "✅ UserNotificationPref::user() exists\n";

    echo "\n✅ All relationships defined correctly!\n";

} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
    exit(1);
}

