<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kb_gap_suggestions', function (Blueprint $table) {
            $table->id();
            $table->string('topic', 191);
            $table->text('reason')->nullable();
            $table->string('suggested_title', 191);
            $table->string('priority', 16)->default('medium');
            $table->string('status', 16)->default('open')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kb_gap_suggestions');
    }
};
