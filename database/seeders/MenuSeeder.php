<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

/** Recreates the navigation that was previously hardcoded in navbar.html. */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        // The legacy menus table may contain old test rows from the todo app; only seed portfolio
        // navigation when no item has been configured with the new CMS columns yet.
        if (Menu::whereNotNull('route')->orWhereNotNull('url')->orWhere('link_type', '!=', 'normal')->exists()) {
            return;
        }

        $items = [
            ['Home', '/#home', 'home'],
            ['Projects', '/#projects', 'work'],
            ['Skills', '/#skills', 'bolt'],
            ['Experience', '/#experience', 'timeline'],
            ['Services', '/#services', 'design_services'],
            ['Contact', '/#contact', 'mail'],
            ['About', '/#about', 'person'],
        ];
        foreach ($items as $i => [$name, $route, $icon]) {
            Menu::create(['menu_name' => $name, 'label' => $name, 'link_type' => 'normal', 'route' => $route,
                'icon' => $icon, 'sort_order' => $i + 1, 'record_status' => 1]);
        }

        // Example of a nested submenu: Projects → "All projects" listing page.
        $projects = Menu::where('menu_name', 'Projects')->first();
        $projects->update(['link_type' => 'dropdown', 'route' => null]);
        Menu::create(['parent_id' => $projects->id, 'menu_name' => 'Featured', 'label' => 'Featured projects', 'link_type' => 'normal',
            'route' => '/#projects', 'sort_order' => 1, 'record_status' => 1, 'icon' => 'star']);
        Menu::create(['parent_id' => $projects->id, 'menu_name' => 'All projects', 'label' => 'All projects', 'link_type' => 'project_listing',
            'route' => '/projects', 'sort_order' => 2, 'record_status' => 1, 'icon' => 'grid_view',
            'short_description' => 'Browse every published project.']);
    }
}
