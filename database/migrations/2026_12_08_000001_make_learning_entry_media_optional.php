<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_entries', function (Blueprint $table) {
            $table->text('image')->nullable()->change();
            $table->text('video_url')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('learning_entries')->whereNull('image')->update(['image' => '']);
        DB::table('learning_entries')->whereNull('video_url')->update(['video_url' => '']);

        Schema::table('learning_entries', function (Blueprint $table) {
            $table->text('image')->nullable(false)->change();
            $table->text('video_url')->nullable(false)->change();
        });
    }
};
