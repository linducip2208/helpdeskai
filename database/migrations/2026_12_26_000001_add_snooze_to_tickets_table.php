<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            if (! Schema::hasColumn('tickets', 'snoozed_until')) {
                $table->timestamp('snoozed_until')->nullable()->after('sla_breached')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            if (Schema::hasColumn('tickets', 'snoozed_until')) {
                $table->dropIndex(['snoozed_until']);
                $table->dropColumn('snoozed_until');
            }
        });
    }
};
