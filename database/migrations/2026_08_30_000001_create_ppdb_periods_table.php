<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('school_year', 9);
            $table->text('description')->nullable();
            $table->text('requirements');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('quota')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();

            $table->unique(['name', 'school_year']);
            $table->index(['is_active', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_periods');
    }
};
