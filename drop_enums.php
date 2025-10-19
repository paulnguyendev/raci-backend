<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    DB::statement("DROP TYPE IF EXISTS user_role CASCADE");
    DB::statement("DROP TYPE IF EXISTS contact_channel CASCADE");
    DB::statement("DROP TYPE IF EXISTS task_status CASCADE");
    DB::statement("DROP TYPE IF EXISTS task_priority CASCADE");
    DB::statement("DROP TYPE IF EXISTS comment_type CASCADE");
    DB::statement("DROP TYPE IF EXISTS comment_source CASCADE");
    DB::statement("DROP TYPE IF EXISTS activity_action CASCADE");
    DB::statement("DROP TYPE IF EXISTS notification_digest CASCADE");
    DB::statement("DROP TYPE IF EXISTS notification_channel CASCADE");
    DB::statement("DROP TYPE IF EXISTS notification_status CASCADE");
    
    echo "✅ All enum types dropped\n";
} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

