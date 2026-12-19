<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Columns for managing the knowledge base from the web and for tracking recommendation status.
     */
    public function up(): void
    {
        Schema::table('expert_rules', function (Blueprint $table) {
            // Estimated saving as a percentage of the appliance's monthly kWh; null = engine default.
            $table->decimal('saving_percent', 5, 2)->nullable()->after('priority');
        });

        Schema::table('recommendation_history', function (Blueprint $table) {
            // Which subject the rule fired for ("household" or "appliance:{id}"), so a user's status
            // survives re-analysis of the same period.
            $table->string('context_key', 40)->nullable()->after('rule_code');
            $table->timestamp('status_changed_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('recommendation_history', function (Blueprint $table) {
            $table->dropColumn(['context_key', 'status_changed_at']);
        });

        Schema::table('expert_rules', function (Blueprint $table) {
            $table->dropColumn('saving_percent');
        });
    }
};
