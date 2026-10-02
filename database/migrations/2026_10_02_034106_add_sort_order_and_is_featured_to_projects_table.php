<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (!Schema::hasColumn('projects', 'sort_order')) {
                $table->unsignedInteger('sort_order')
                    ->default(0)
                    ->after('status');

                $table->index('sort_order');
            }

            if (!Schema::hasColumn('projects', 'is_featured')) {
                $table->boolean('is_featured')
                    ->default(false)
                    ->after('sort_order');

                $table->index('is_featured');
            }
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'sort_order')) {
                $table->dropIndex(['sort_order']);
                $table->dropColumn('sort_order');
            }

            if (Schema::hasColumn('projects', 'is_featured')) {
                $table->dropIndex(['is_featured']);
                $table->dropColumn('is_featured');
            }
        });
    }
};