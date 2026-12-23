<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('calendar_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title')->nullable(); // Optional override; falls back to Task->name
            $table->dateTime('start_datetime')->index();
            $table->dateTime('end_datetime')->index();
            $table->string('timezone')->default('UTC');
            $table->boolean('all_day')->default(false);
            $table->string('uploaded')->nullable()->index(); // Matches your scopeByUpload($uploadId)
            $table->nullableMorphs('owner');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_tasks');
    }
};
