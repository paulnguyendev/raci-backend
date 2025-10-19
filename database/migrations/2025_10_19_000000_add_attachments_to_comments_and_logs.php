<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add attachments column to task_comments table
        if (!Schema::hasColumn('task_comments', 'attachments')) {
            Schema::table('task_comments', function (Blueprint $table) {
                $table->jsonb('attachments')->nullable()->after('external_meta');
            });
        }

        // Add attachments column to task_activity_logs table
        if (!Schema::hasColumn('task_activity_logs', 'attachments')) {
            Schema::table('task_activity_logs', function (Blueprint $table) {
                $table->jsonb('attachments')->nullable()->after('new_value');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('task_comments', function (Blueprint $table) {
            $table->dropColumn('attachments');
        });

        Schema::table('task_activity_logs', function (Blueprint $table) {
            $table->dropColumn('attachments');
        });
    }
};

