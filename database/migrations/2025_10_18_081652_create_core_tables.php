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
        DB::statement("CREATE TYPE contact_channel AS ENUM ('zalo', 'email', 'phone', 'other')");
        DB::statement("CREATE TYPE task_status AS ENUM ('todo', 'doing', 'review', 'approval', 'reopen', 'done')");
        DB::statement("CREATE TYPE task_priority AS ENUM ('low', 'medium', 'high', 'urgent')");

        // Create contacts table
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->string('display_name', 150);
            $table->string('channel_uid', 150)->nullable();
            $table->text('note')->nullable();
            $table->timestampsTz();
        });

        // Add channel column with enum type
        DB::statement("ALTER TABLE contacts ADD COLUMN channel contact_channel NOT NULL DEFAULT 'zalo'");

        // Create tasks table with RACI relationships
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->text('description')->nullable();

            // Foreign keys for RACI
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('consulted_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('accountable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('accountable_contact_id')->nullable()->constrained('contacts')->nullOnDelete();

            // JSONB fields
            $table->jsonb('informed_user_ids')->nullable();
            $table->jsonb('approval_proof')->nullable();
            $table->jsonb('attachments')->nullable();

            // Dates
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->date('completed_at')->nullable();

            // Status tracking
            $table->boolean('mentor_review_pending')->default(false);
            $table->text('mentor_comment')->nullable();
            $table->text('client_feedback')->nullable();

            $table->timestampsTz();
        });

        // Add enum columns with proper types
        DB::statement("ALTER TABLE tasks ADD COLUMN status task_status NOT NULL DEFAULT 'todo'");
        DB::statement("ALTER TABLE tasks ADD COLUMN priority task_priority NOT NULL DEFAULT 'medium'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('contacts');
        DB::statement("DROP TYPE IF EXISTS task_priority");
        DB::statement("DROP TYPE IF EXISTS task_status");
        DB::statement("DROP TYPE IF EXISTS contact_channel");
    }
};
