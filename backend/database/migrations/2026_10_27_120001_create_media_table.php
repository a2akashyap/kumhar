<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('title');
            $table->string('alt_text', 150)->nullable();
            $table->string('caption', 300)->nullable();
            $table->text('description')->nullable();
            $table->string('mime_type', 120);
            $table->string('extension', 10);
            $table->string('type', 20)->index();
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
