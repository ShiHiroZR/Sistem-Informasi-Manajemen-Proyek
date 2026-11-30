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
        Schema::table('projects', function (Blueprint $table) {
            $table->date('target_end_date')->nullable()->after('bidding_deadline');
        });

        Schema::table('proposals', function (Blueprint $table) {
            $table->decimal('offered_budget', 15, 2)->nullable()->after('notes');
            $table->unsignedInteger('offered_duration')->nullable()->after('offered_budget');
            $table->unsignedInteger('team_size')->nullable()->after('offered_duration');
            $table->json('milestones_data')->nullable()->after('team_size');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn(['offered_budget', 'offered_duration', 'team_size', 'milestones_data']);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['target_end_date']);
        });
    }
};
