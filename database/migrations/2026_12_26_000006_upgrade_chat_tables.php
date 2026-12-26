<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            if (! Schema::hasColumn('conversations', 'subject')) {
                $table->string('subject', 191)->nullable()->after('status');
            }
            if (! Schema::hasColumn('conversations', 'converted_ticket_id')) {
                $table->foreignId('converted_ticket_id')->nullable()->after('assigned_to')->constrained('tickets')->nullOnDelete();
            }
        });

        Schema::table('conversation_messages', function (Blueprint $table) {
            if (! Schema::hasColumn('conversation_messages', 'sender_type')) {
                $table->string('sender_type', 16)->default('customer')->after('type');
                $table->index(['conversation_id', 'created_at']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('conversation_messages', function (Blueprint $table) {
            if (Schema::hasColumn('conversation_messages', 'sender_type')) {
                $table->dropIndex(['conversation_id', 'created_at']);
                $table->dropColumn('sender_type');
            }
        });

        Schema::table('conversations', function (Blueprint $table) {
            if (Schema::hasColumn('conversations', 'converted_ticket_id')) {
                $table->dropConstrainedForeignId('converted_ticket_id');
            }
            if (Schema::hasColumn('conversations', 'subject')) {
                $table->dropColumn('subject');
            }
        });
    }
};
