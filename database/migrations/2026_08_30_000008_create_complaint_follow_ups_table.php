<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaint_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_ticket_id')->constrained()->cascadeOnDelete();
            $table->text('note');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['complaint_ticket_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_follow_ups');
    }
};
