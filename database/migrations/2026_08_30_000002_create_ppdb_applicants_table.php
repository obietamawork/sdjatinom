<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppdb_period_id')->constrained('ppdb_periods')->restrictOnDelete();
            $table->string('registration_number', 40)->nullable()->unique();
            $table->string('full_name', 150);
            $table->string('nisn', 10)->nullable();
            $table->string('nik', 16);
            $table->char('gender', 1);
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->text('address');
            $table->string('previous_school', 150)->nullable();
            $table->string('guardian_name', 150);
            $table->string('guardian_relationship', 50);
            $table->string('guardian_phone', 30);
            $table->string('guardian_email')->nullable();
            $table->string('status', 30)->index();
            $table->dateTime('submitted_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['ppdb_period_id', 'nik']);
            $table->unique(['ppdb_period_id', 'nisn']);
            $table->index(['ppdb_period_id', 'status']);
            $table->index('full_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_applicants');
    }
};
