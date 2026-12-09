<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('submenus', function (Blueprint $table) {
            $table->id(); // Id
            $table->string('submenu_name'); // SubmenuName
            $table->foreignId('menu_id')->constrained('menus')->onDelete('cascade'); // MenuId (FK -> menus.id)
            $table->tinyInteger('record_status')->default(1); // Recordstatus
            $table->timestamps();
            // Note: MenuName is not duplicated in submenus table -
            // it's fetched via the menu() relationship instead of storing it redundantly.
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submenus');
    }
};
