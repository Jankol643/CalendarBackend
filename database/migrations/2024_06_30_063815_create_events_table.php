<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('start_datetime')->index();
            $table->dateTime('end_datetime')->index();
            $table->string('timezone')->default('UTC');
            $table->boolean('all_day')->default(false);
            $table->string('location')->nullable();
            $table->foreignId('calendar_id')->nullable()->constrained()->nullOnDelete();
            $table->string('uploaded')->nullable()->index();
            $table->nullableMorphs('owner');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
