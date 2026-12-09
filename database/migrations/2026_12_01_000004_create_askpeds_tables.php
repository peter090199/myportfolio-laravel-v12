<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Intent categories (greeting, skills, projects, contact ...)
        Schema::create('ai_intents', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();      // machine name
            $table->string('label');
            $table->json('keywords')->nullable();      // words / phrases that signal this intent
            $table->text('default_response')->nullable();
            $table->string('link_label')->nullable();
            $table->string('link_route')->nullable();  // e.g. /#skills
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Knowledge base entries; FAQs are entries flagged is_faq.
        Schema::create('ai_knowledge', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intent_id')->nullable()->constrained('ai_intents')->nullOnDelete();
            $table->string('question');
            $table->text('answer');
            $table->json('keywords')->nullable();
            $table->boolean('is_faq')->default(false);
            $table->boolean('is_suggested')->default(false);
            $table->string('link_label')->nullable();
            $table->string('link_route')->nullable();
            $table->unsignedSmallInteger('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'priority']);
        });

        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 64)->unique();
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('last_intent', 60)->nullable();
            $table->foreignId('last_knowledge_id')->nullable()->constrained('ai_knowledge')->nullOnDelete();
            $table->unsignedInteger('message_count')->default(0);
            $table->timestamps();
        });

        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('role', 10); // user|bot
            $table->text('text');
            $table->string('intent', 60)->nullable()->index();
            $table->foreignId('knowledge_id')->nullable()->constrained('ai_knowledge')->nullOnDelete();
            $table->decimal('confidence', 5, 3)->nullable();
            $table->boolean('was_answered')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
        Schema::dropIfExists('ai_knowledge');
        Schema::dropIfExists('ai_intents');
    }
};
