<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendars', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->string('color', 7)->default('#039be5'); // Hex-Farbcode (#RRGGBB)
            $table->string('timezone', 64)->default('Europe/Vienna');
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Verhindert doppelte Kalendernamen pro Benutzer auf DB-Ebene & beschleunigt Abfragen
            $table->unique(['user_id', 'name', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendars');
    }
};
