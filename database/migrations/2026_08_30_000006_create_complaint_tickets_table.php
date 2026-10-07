<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaint_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 40)->nullable()->unique();
            $table->string('submission_type', 30)->index();
            $table->boolean('is_anonymous')->default(false)->index();
            $table->string('name', 150)->nullable();
            $table->string('contact', 150)->nullable();
            $table->string('category', 40)->index();
            $table->string('title', 180);
            $table->text('chronology');
            $table->string('attachment_original_name')->nullable();
            $table->string('attachment_stored_path')->nullable();
            $table->string('attachment_mime_type', 100)->nullable();
            $table->unsignedBigInteger('attachment_size')->nullable();
            $table->string('status', 30)->index();
            $table->dateTime('submitted_at')->index();
            $table->timestamps();

            $table->index(['status', 'submitted_at']);
            $table->index('title');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_tickets');
    }
};
