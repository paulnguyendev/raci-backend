<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Add 'request_fix' and 'bypass' values to activity_action enum
     */
    public function up(): void
    {
        // PostgreSQL: Add new enum values
        DB::statement("ALTER TYPE activity_action ADD VALUE 'request_fix' BEFORE 'reopen'");
        DB::statement("ALTER TYPE activity_action ADD VALUE 'bypass' BEFORE 'auto_approve_review'");
    }

    /**
     * Reverse the migrations.
     * 
     * Note: PostgreSQL doesn't support removing enum values directly.
     * This migration is one-way only.
     */
    public function down(): void
    {
        // PostgreSQL doesn't support removing enum values
        // To rollback, you would need to:
        // 1. Create a new enum type without the values
        // 2. Migrate data
        // 3. Drop old enum and rename new one
        // For now, we'll just document this limitation
        
        echo "⚠️  PostgreSQL doesn't support removing enum values.\n";
        echo "To fully rollback, manually execute:\n";
        echo "ALTER TYPE activity_action RENAME TO activity_action_old;\n";
        echo "CREATE TYPE activity_action AS ENUM ('create', 'update', 'status_change', 'assign_change', 'comment', 'approve', 'reopen', 'auto_approve_review');\n";
        echo "ALTER TABLE task_activity_logs ALTER COLUMN action TYPE activity_action USING action::text::activity_action;\n";
        echo "DROP TYPE activity_action_old;\n";
    }
};

