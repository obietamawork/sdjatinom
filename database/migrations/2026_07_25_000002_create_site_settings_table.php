<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 50)->unique();
            $table->string('school_name', 255);
            $table->string('school_short_name', 100)->nullable();
            $table->string('tagline', 255)->nullable();
            $table->string('principal_name', 255)->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('office_hours', 255)->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->string('facebook_url', 500)->nullable();
            $table->string('instagram_url', 500)->nullable();
            $table->string('youtube_url', 500)->nullable();
            $table->string('meta_description', 255)->nullable();
            $table->text('footer_text')->nullable();
            $table->timestamps();

            $table->index('setting_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
