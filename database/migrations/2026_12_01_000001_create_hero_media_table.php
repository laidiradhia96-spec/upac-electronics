<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_media', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('alt')->nullable();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum', 64);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(false);
            $table->boolean('is_previous')->default(false);
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'is_previous']);
            $table->index('checksum');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_media');
    }
};
