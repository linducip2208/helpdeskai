<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'skills')) {
                $table->json('skills')->nullable()->after('timezone');
            }
            if (! Schema::hasColumn('users', 'max_open_tickets')) {
                $table->unsignedSmallInteger('max_open_tickets')->nullable()->after('skills');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'skills')) {
                $table->dropColumn('skills');
            }
            if (Schema::hasColumn('users', 'max_open_tickets')) {
                $table->dropColumn('max_open_tickets');
            }
        });
    }
};
