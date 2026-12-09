<?php

namespace Database\Seeders;

use App\Models\PublishedTemplate;
use App\Services\TemplateService;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    public function run(TemplateService $templates): void
    {
        $templates->syncRegistry();

        // Publish the default template once so the site has a live design.
        if (!PublishedTemplate::exists()) {
            $templates->publish($templates->findOrFail(config('portfolio.default_template')), null, 'Initial publish');
        }
    }
}
