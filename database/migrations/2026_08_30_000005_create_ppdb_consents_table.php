<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppdb_applicant_id')->unique()->constrained('ppdb_applicants')->cascadeOnDelete();
            $table->string('consent_version', 30);
            $table->dateTime('consented_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_consents');
    }
};
