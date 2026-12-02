<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('slug', 100)->unique();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->index(['is_active', 'parent_id', 'name']);
            $table->timestamps(6);
        });

        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('locations')->restrictOnDelete();
            $table->string('slug', 100)->unique();
            $table->string('name', 120);
            $table->enum('kind', ['city', 'district', 'town']);
            $table->boolean('is_active')->default(true);
            $table->index(['is_active', 'kind', 'name']);
            $table->timestamps(6);
        });

        Schema::create('listings', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->string('title', 160);
            $table->text('description');
            $table->unsignedInteger('price_grosze')->nullable();
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->dateTime('published_at', 6)->nullable();
            $table->dateTime('expires_at', 6)->nullable();
            $table->string('cover_filename', 128)->nullable();
            $table->timestamps(6);
            $table->index(['status', 'published_at', 'id']);
            $table->index(['category_id', 'status', 'published_at', 'id']);
            $table->index(['location_id', 'status', 'published_at', 'id']);
            $table->index(['status', 'expires_at']);
            $table->fullText(['title', 'description']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('categories');
    }
};
