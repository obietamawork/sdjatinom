<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->string('category'); // AchievementCategory enum
            $table->string('level'); // AchievementLevel enum
            $table->string('recipient_type'); // AchievementRecipientType enum
            $table->string('recipient_name', 255)->nullable();
            $table->boolean('show_recipient_name')->default(false);
            $table->string('organizer', 255)->nullable();
            $table->date('achievement_date');
            $table->string('summary', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft'); // AchievementStatus enum
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_public')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('category');
            $table->index('level');
            $table->index('recipient_type');
            $table->index('status');
            $table->index('published_at');
            $table->index('achievement_date');
            $table->index('is_featured');
            $table->index('is_public');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievements');
    }
};
