<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            if (! Schema::hasColumn('tickets', 'ai_sla_prediction')) {
                $table->json('ai_sla_prediction')->nullable()->after('ai_classified_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            if (Schema::hasColumn('tickets', 'ai_sla_prediction')) {
                $table->dropColumn('ai_sla_prediction');
            }
        });
    }
};
