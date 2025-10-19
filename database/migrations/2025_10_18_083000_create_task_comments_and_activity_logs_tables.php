<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create enum types
        DB::statement("CREATE TYPE comment_type AS ENUM ('question', 'answer', 'note', 'feedback', 'system')");
        DB::statement("CREATE TYPE comment_source AS ENUM ('internal', 'external')");
        DB::statement("CREATE TYPE activity_action AS ENUM ('create', 'update', 'status_change', 'assign_change', 'comment', 'approve', 'reopen', 'auto_approve_review')");

        // Create task_comments table
        Schema::create('task_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('content');
            $table->jsonb('external_meta')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        // Add enum columns
        DB::statement("ALTER TABLE task_comments ADD COLUMN type comment_type NOT NULL DEFAULT 'note'");
        DB::statement("ALTER TABLE task_comments ADD COLUMN source comment_source NOT NULL DEFAULT 'internal'");

        // Create task_activity_logs table
        Schema::create('task_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('old_value')->nullable();
            $table->jsonb('new_value')->nullable();
            $table->timestampsTz();
        });

        // Add enum column
        DB::statement("ALTER TABLE task_activity_logs ADD COLUMN action activity_action NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_activity_logs');
        Schema::dropIfExists('task_comments');
        DB::statement("DROP TYPE IF EXISTS activity_action");
        DB::statement("DROP TYPE IF EXISTS comment_source");
        DB::statement("DROP TYPE IF EXISTS comment_type");
    }
};

