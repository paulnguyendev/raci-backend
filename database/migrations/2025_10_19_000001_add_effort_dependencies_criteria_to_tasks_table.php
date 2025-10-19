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
        Schema::table('tasks', function (Blueprint $table) {
            // Add estimated effort in hours
            $table->unsignedInteger('estimated_effort')->nullable()->after('priority');
            
            // Add task dependencies as JSONB array of task IDs
            $table->jsonb('depends_on')->nullable()->after('estimated_effort');
            
            // Add acceptance criteria for task completion
            $table->text('acceptance_criteria')->nullable()->after('depends_on');
            
            // Add indexes for query optimization
            $table->index('estimated_effort');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex(['estimated_effort']);
            $table->dropColumn(['estimated_effort', 'depends_on', 'acceptance_criteria']);
        });
    }
};

