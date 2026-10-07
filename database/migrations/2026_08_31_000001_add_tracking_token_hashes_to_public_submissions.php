<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ppdb_applicants', function (Blueprint $table) {
            $table->string('tracking_token_hash', 64)->nullable()->unique()->after('registration_number');
        });

        Schema::table('complaint_tickets', function (Blueprint $table) {
            $table->string('tracking_token_hash', 64)->nullable()->unique()->after('ticket_number');
        });
    }

    public function down(): void
    {
        Schema::table('complaint_tickets', function (Blueprint $table) {
            $table->dropUnique(['tracking_token_hash']);
            $table->dropColumn('tracking_token_hash');
        });

        Schema::table('ppdb_applicants', function (Blueprint $table) {
            $table->dropUnique(['tracking_token_hash']);
            $table->dropColumn('tracking_token_hash');
        });
    }
};
