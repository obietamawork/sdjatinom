<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('slug', 255)->unique();
            $table->string('type'); // FacilityType enum
            $table->string('summary', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('location', 255)->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->string('condition'); // FacilityCondition enum
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('type');
            $table->index('condition');
            $table->index('is_active');
            $table->index('is_public');
            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facilities');
    }
};
