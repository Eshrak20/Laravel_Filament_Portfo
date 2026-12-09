<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('education_items', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('subtitle');
            $table->string('status');
            $table->string('icon');
            $table->unsignedSmallInteger('start_year');
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->text('description')->nullable();
            $table->string('institution')->nullable();
            $table->string('credential_url')->nullable();
            $table->string('type')->index();
            $table->string('logo')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['is_active', 'type', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('education_items');
    }
};
