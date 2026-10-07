<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppdb_applicant_id')->constrained('ppdb_applicants')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('original_name');
            $table->string('stored_path')->unique();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();

            $table->unique(['ppdb_applicant_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_documents');
    }
};
