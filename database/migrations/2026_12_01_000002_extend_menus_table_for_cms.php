<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Reuses the existing `menus` table: menu_name = title, record_status = visibility (1 visible / 0 hidden).
// parent_id makes it self-referencing, so menus and nested submenus share one table.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('menus')->nullOnDelete();
            $table->string('label')->nullable()->after('menu_name');
            $table->string('slug')->nullable()->unique()->after('label');
            $table->string('icon', 100)->nullable();
            $table->string('image_path')->nullable();
            $table->string('banner_path')->nullable();
            $table->string('short_description', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('link_type', 30)->default('normal'); // normal|dropdown|content_page|project_listing|external
            $table->string('route')->nullable();
            $table->string('url', 2048)->nullable();
            $table->boolean('open_in_new_tab')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 500)->nullable();
            $table->index(['parent_id', 'sort_order']);
            $table->index('record_status');
        });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropIndex(['parent_id', 'sort_order']);
            $table->dropIndex(['record_status']);
            $table->dropUnique(['slug']);
            $table->dropColumn(['parent_id', 'label', 'slug', 'icon', 'image_path', 'banner_path', 'short_description',
                'description', 'link_type', 'route', 'url', 'open_in_new_tab', 'sort_order', 'seo_title', 'seo_description']);
        });
    }
};
