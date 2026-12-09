<?php

namespace Database\Seeders;

use App\Models\Experience;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use App\Models\WebsiteSetting;
use Illuminate\Database\Seeder;

/**
 * Initial content migrated 1:1 from the previously hardcoded Angular pages and the
 * existing AskPeds knowledge file. Nothing here is invented: clients, testimonials,
 * social URLs and project dates were not present before and are left for the admin to add.
 */
class PortfolioContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->settings();

        if (!Project::exists()) {
            $projects = [
                ['name' => 'Nexsuz', 'slug' => 'nexsuz', 'category' => 'Web',
                    'short_description' => 'Professional networking platform connecting job seekers, professionals, recruiters and companies.',
                    'technologies' => ['Angular', 'Laravel', 'MySQL', 'Cloudflare'], 'project_url' => 'https://nexsuz.com', 'domain' => 'nexsuz.com',
                    'status' => 'completed', 'is_featured' => true],
                ['name' => 'Todo Management', 'slug' => 'todo-management', 'category' => 'Mobile',
                    'short_description' => 'Responsive task management application with authentication and Firebase integration.',
                    'technologies' => ['Ionic', 'Firebase', 'TypeScript'], 'status' => 'completed'],
                ['name' => 'Nexsuz Mobile', 'slug' => 'nexsuz-mobile', 'category' => 'Mobile',
                    'short_description' => 'Cross-platform mobile application connected to a Laravel API backend.',
                    'technologies' => ['Ionic', 'Laravel'], 'status' => 'coming_soon'],
                ['name' => 'Customize Payroll System', 'slug' => 'payroll-system', 'category' => 'Desktop',
                    'short_description' => 'Mariosoft Business payroll system for employee records, salary computation, deductions and payslip generation.',
                    'technologies' => ['C#', '.NET', 'SQL Server'], 'status' => 'completed'],
            ];
            foreach ($projects as $i => $p) {
                Project::create($p + ['description' => $p['short_description'], 'sort_order' => $i + 1, 'is_published' => true]);
            }
        }

        if (!Skill::exists()) {
            $skills = [
                ['Angular', 95, 'Frontend'], ['C# / .NET', 98, 'Backend'], ['Laravel', 92, 'Backend'], ['SQL Server', 98, 'Database'],
                ['React', 80, 'Frontend'], ['Ionic', 95, 'Mobile'], ['React Native', 78, 'Mobile'], ['Firebase', 91, 'Database'],
            ];
            foreach ($skills as $i => [$name, $level, $cat]) {
                Skill::create(['name' => $name, 'level' => $level, 'category' => $cat, 'sort_order' => $i + 1, 'is_published' => true]);
            }
        }

        if (!Experience::exists()) {
            Experience::create(['title' => 'Full Stack Developer', 'company' => 'MarioSoft Solutions Inc.', 'is_current' => true, 'icon' => 'code',
                'description' => 'Developing and maintaining full-stack business applications, payroll systems, REST APIs and modern web interfaces.',
                'technologies' => ['Angular', 'Laravel', 'REST API', 'Database'], 'sort_order' => 1]);
            Experience::create(['title' => 'Web Application Development', 'company' => 'Full Stack Development', 'icon' => 'web',
                'description' => 'Developing frontend and backend systems using Angular, Laravel, REST APIs and relational databases.',
                'technologies' => ['Angular', 'Laravel', 'REST API', 'MySQL'], 'sort_order' => 2]);
            Experience::create(['title' => 'Cross-Platform Development', 'company' => 'Mobile Application Development', 'icon' => 'phone_android',
                'description' => 'Building cross-platform mobile applications using Ionic, React Native and Expo.',
                'technologies' => ['Ionic', 'React Native', 'Expo'], 'sort_order' => 3]);
        }

        if (!Service::exists()) {
            $services = [
                ['Web Development', 'web', 'Web applications built with Angular, Laravel and modern web technologies.'],
                ['Mobile Application Development', 'phone_iphone', 'Cross-platform mobile apps with Ionic, Angular and Capacitor.'],
                ['API Development', 'api', 'REST APIs that connect web, mobile and business systems.'],
                ['Backend Development', 'dns', 'Server-side systems with Laravel, PHP, C# and .NET.'],
                ['Database Development', 'storage', 'Relational database design with MySQL and SQL Server, plus Firebase.'],
                ['Business Application Development', 'business_center', 'Practical business systems such as payroll, built around real needs.'],
            ];
            foreach ($services as $i => [$title, $icon, $desc]) {
                Service::create(['title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'icon' => $icon,
                    'short_description' => $desc, 'sort_order' => $i + 1, 'is_published' => true]);
            }
        }
    }

    private function settings(): void
    {
        $defaults = [
            'general' => [
                'site_name' => 'Pedsfolio',
                'owner_name' => 'Pedro L. Yorpo Jr.',
                'tagline' => 'Software Engineer · Full-Stack Developer',
                'logo_path' => null,
                'favicon_path' => '/portfolio.png',
                'resume_path' => '/assets/resume/pedroyorpo-resume.pdf',
                'footer_note' => 'Built with Angular & Laravel',
                'availability_text' => 'Available for projects',
            ],
            'seo' => [
                'seo_title' => 'Pedro Yorpo — Software Engineer & Full-Stack Developer',
                'seo_description' => 'Portfolio of Pedro Yorpo: reliable web, mobile and business applications built with Angular, Laravel, C#/.NET and Ionic.',
                'seo_keywords' => 'Pedro Yorpo, software engineer, full-stack developer, Angular, Laravel, .NET, Ionic, Cebu',
                'canonical_url' => null,
                'og_image_path' => '/assets/images/portfolio.png',
            ],
            'domain' => ['primary_domain' => null, 'force_https' => true, 'project_domains' => [['label' => 'Nexsuz', 'url' => 'https://nexsuz.com']]],
            'contact' => [
                'contact_email' => 'pedroyorpo17@gmail.com',
                'contact_phone' => '+63 993 8151 373',
                'contact_location' => 'Cordova, Philippines',
                'contact_intro' => "I'm always interested in hearing about new projects, creative ideas, and opportunities.",
            ],
            'social' => ['social_links' => []],
            'content' => [
                'hero_greeting' => "Hi, I'm",
                'hero_title' => 'Yorpo, Pedro L.',
                'hero_subtitle' => 'I design and build reliable web, mobile and business applications using modern technologies and clean architecture.',
                'hero_roles' => ['Software Engineer', 'Full-Stack Developer'],
                'hero_stack' => ['Angular', 'C#', 'PHP', 'Laravel', 'Ionic'],
                'hero_primary_cta_label' => 'View my work',
                'hero_primary_cta_link' => '/#projects',
                'about_title' => 'About Me',
                'about_subtitle' => 'Turning problems into solutions.',
                'about_body' => "I'm a software developer focused on creating practical technology that solves real business problems. My work spans web applications, desktop systems, mobile applications and API-driven platforms. I enjoy transforming complex requirements into clean, maintainable and reliable software.",
                'about_image_path' => null,
                'about_highlights' => [
                    ['title' => 'Development', 'text' => 'Web, mobile and desktop applications.'],
                    ['title' => 'Backend', 'text' => 'APIs, databases and business systems.'],
                    ['title' => 'Solutions', 'text' => 'Practical software built around real needs.'],
                ],
                'projects_intro' => "A selection of applications and systems I've designed and developed.",
                'services_intro' => 'What I can build for you.',
                'clients_intro' => 'Organisations I have worked with.',
            ],
            'askpeds' => [
                'askpeds_enabled' => true,
                'askpeds_welcome' => "Hi! I'm AskPeds AI 👋 Ask me anything about Pedro's skills, projects, experience, and development work.",
                'askpeds_fallback' => "I don't have that information on this website. I can help with Pedro's skills, projects, experience, services or how to contact him — or reach out through the Contact section.",
            ],
        ];

        foreach ($defaults as $group => $values) {
            foreach ($values as $key => $value) {
                if (!WebsiteSetting::where('key', $key)->exists()) {
                    WebsiteSetting::create(['group' => $group, 'key' => $key, 'value' => $value, 'is_public' => true]);
                }
            }
        }
    }
}
