<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Template registry: one row per available template (identifier + factory defaults).
        Schema::create('website_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('defaults');
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });

        // Draft customisation per template (never served publicly).
        Schema::create('template_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_template_id')->unique()->constrained('website_templates')->cascadeOnDelete();
            $table->json('draft_config');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Publication history; exactly one row is_current = the live design.
        Schema::create('published_template', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_template_id')->constrained('website_templates')->cascadeOnDelete();
            $table->json('config');
            $table->boolean('is_current')->default(false)->index();
            $table->string('note')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('published_template');
        Schema::dropIfExists('template_settings');
        Schema::dropIfExists('website_templates');
    }
};
