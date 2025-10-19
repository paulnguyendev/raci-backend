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
        DB::statement("CREATE TYPE notification_digest AS ENUM ('immediate', 'hourly', 'daily', 'weekly')");
        DB::statement("CREATE TYPE notification_channel AS ENUM ('in_app', 'email')");
        DB::statement("CREATE TYPE notification_status AS ENUM ('queued', 'sent', 'failed')");

        // Create user_notification_prefs table
        Schema::create('user_notification_prefs', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->boolean('email_enabled')->default(true);
            $table->boolean('in_app_enabled')->default(true);
            $table->timeTz('quiet_hours_start')->nullable();
            $table->timeTz('quiet_hours_end')->nullable();
            $table->timestampsTz();
        });

        // Add enum column
        DB::statement("ALTER TABLE user_notification_prefs ADD COLUMN digest notification_digest NOT NULL DEFAULT 'immediate'");

        // Create notifications table
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('subject');
            $table->text('body');
            $table->string('link_url')->nullable();
            $table->jsonb('data')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestampsTz();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('read_at')->nullable();
        });

        // Add enum columns
        DB::statement("ALTER TABLE notifications ADD COLUMN channel notification_channel NOT NULL");
        DB::statement("ALTER TABLE notifications ADD COLUMN status notification_status NOT NULL DEFAULT 'queued'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('user_notification_prefs');
        DB::statement("DROP TYPE IF EXISTS notification_status");
        DB::statement("DROP TYPE IF EXISTS notification_channel");
        DB::statement("DROP TYPE IF EXISTS notification_digest");
    }
};

