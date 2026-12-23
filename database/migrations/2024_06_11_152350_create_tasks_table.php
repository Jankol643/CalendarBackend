<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status')->default('pending')->index();
            $table->unsignedTinyInteger('priority')->default(2)->index();
            $table->dateTime('due_date')->nullable()->index();
            $table->dateTime('completed_at')->nullable();
            $table->unsignedInteger('duration')->default(0); // Estimated/rolled-up minutes
            $table->foreignId('calendar_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_task_id')->nullable()->constrained('tasks')->cascadeOnDelete();
            $table->nullableMorphs('owner');
            $table->integer('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->string('uploaded')->nullable()->index(); // Preserved as string/nullable to support upload batch IDs
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
