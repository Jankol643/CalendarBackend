<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color', 7)->nullable(); // Hex color for FullCalendar
            $table->foreignId('parent_id')->nullable()->constrained('categories')->cascadeOnDelete();
            $table->unsignedTinyInteger('depth')->default(0); // 0 = Level 1, 1 = Level 2, 2 = Level 3+
            $table->integer('sort_order')->default(0);
            $table->nullableMorphs('owner'); // User now, Team later
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['parent_id', 'name', 'owner_type', 'owner_id'], 'categories_hierarchy_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
