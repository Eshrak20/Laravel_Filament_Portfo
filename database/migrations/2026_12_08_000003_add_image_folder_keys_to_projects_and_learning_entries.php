<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['projects', 'learning_entries'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->ulid('image_folder_key')->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        foreach (['projects', 'learning_entries'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropUnique(['image_folder_key']);
                $table->dropColumn('image_folder_key');
            });
        }
    }
};
