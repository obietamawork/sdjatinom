<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that receive one optional processed image.
     *
     * @return array<int, string>
     */
    private function tables(): array
    {
        return [
            'posts',
            'announcements',
            'agendas',
            'staff_members',
            'facilities',
            'achievements',
        ];
    }

    public function up(): void
    {
        foreach ($this->tables() as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('image_disk')->nullable()->after('slug');
                $table->string('image_path')->nullable()->after('image_disk');
                $table->string('thumbnail_path')->nullable()->after('image_path');
                $table->string('image_alt_text', 160)->nullable()->after('thumbnail_path');
                $table->unsignedInteger('image_width')->nullable()->after('image_alt_text');
                $table->unsignedInteger('image_height')->nullable()->after('image_width');
                $table->unsignedInteger('image_file_size')->nullable()->after('image_height');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables() as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn([
                    'image_disk',
                    'image_path',
                    'thumbnail_path',
                    'image_alt_text',
                    'image_width',
                    'image_height',
                    'image_file_size',
                ]);
            });
        }
    }
};
