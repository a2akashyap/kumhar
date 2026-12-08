<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->string('greeting', 60)->nullable();
            $table->string('title');
            $table->string('text', 300);
            $table->string('primary_label', 40)->nullable();
            $table->string('primary_url', 255)->nullable();
            $table->string('secondary_label', 40)->nullable();
            $table->string('secondary_url', 255)->nullable();
            $table->string('photo');
            $table->string('photo_alt', 150)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_slides');
    }
};
