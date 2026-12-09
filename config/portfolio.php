<?php

/*
|--------------------------------------------------------------------------
| Portfolio CMS configuration
|--------------------------------------------------------------------------
| The template registry below is the single source of truth for template
| identifiers and their factory defaults. `php artisan portfolio:sync-templates`
| (also run by the DatabaseSeeder) copies it into the `website_templates` table.
*/

$sections = fn (array $order, array $hidden = []) => array_map(
    fn ($key) => ['key' => $key, 'visible' => !in_array($key, $hidden, true)],
    $order
);

$defaultOrder = ['hero', 'about', 'skills', 'projects', 'experience', 'services', 'clients', 'askpeds', 'contact'];

$base = [
    'mode' => 'light',
    'colors' => [
        'primary' => '#2563eb', 'secondary' => '#0ea5e9', 'background' => '#ffffff',
        'surface' => '#f5f6f8', 'text' => '#1f2329', 'muted' => '#6b7280', 'border' => '#e5e7eb',
    ],
    'typography' => ['headingFont' => 'Inter', 'bodyFont' => 'Inter', 'baseSize' => 16, 'headingWeight' => 700],
    'branding' => ['logoText' => 'PEDRO.', 'logoUrl' => null, 'faviconUrl' => null],
    'header' => [
        'layout' => 'classic', 'sticky' => true, 'showCta' => true,
        'ctaLabel' => "Let's talk", 'ctaLink' => '/#contact', 'showThemeToggle' => false,
    ],
    'footer' => ['layout' => 'simple', 'text' => '', 'showSocial' => true],
    'hero' => ['layout' => 'split', 'backgroundImage' => null, 'overlay' => 0.55, 'showCodeCard' => true],
    'sections' => $sections($defaultOrder),
    'projectCardStyle' => 'card',
    'buttonStyle' => 'rounded',
    'contactLayout' => 'split',
    'radius' => 12,
    'animations' => true,
];

$tpl = fn (array $overrides) => array_replace_recursive($base, $overrides);

return [
    // Where the Angular app lives (used to build password-reset links).
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:4200'),

    // The portfolio has admin-only accounts. Keep this false. (The legacy todo API's
    // /api/auth/register is blocked unless this is explicitly turned on.)
    'allow_public_registration' => (bool) env('ALLOW_PUBLIC_REGISTRATION', false),

    'media' => [
        'max_kb' => 5120,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'max_dimension' => 2400, // larger images are downscaled
        'thumb_width' => 480,
        'categories' => ['general', 'projects', 'clients', 'branding', 'hero', 'menus', 'services', 'gallery'],
    ],

    'template_options' => [
        'fonts' => ['Inter', 'Poppins', 'Space Grotesk', 'JetBrains Mono', 'Playfair Display', 'Roboto', 'Montserrat', 'DM Sans', 'Manrope', 'Sora'],
        'sections' => $defaultOrder,
        'header_layouts' => ['classic', 'centered', 'minimal'],
        'footer_layouts' => ['simple', 'columns', 'minimal'],
        'hero_layouts' => ['split', 'centered', 'minimal', 'image'],
        'project_card_styles' => ['card', 'minimal', 'overlay', 'list'],
        'button_styles' => ['rounded', 'pill', 'square', 'outline'],
        'contact_layouts' => ['split', 'stacked', 'centered'],
        'modes' => ['light', 'dark'],
    ],

    'default_template' => 'developer-portfolio',

    'templates' => [
        'modern-minimal' => [
            'name' => 'Modern Minimal',
            'description' => 'Clean white and gray layout with generous whitespace and quiet typography.',
            'defaults' => $tpl([
                'colors' => ['primary' => '#111827', 'secondary' => '#2563eb', 'background' => '#ffffff', 'surface' => '#f7f7f8', 'text' => '#111827', 'muted' => '#6b7280', 'border' => '#e7e7ea'],
                'typography' => ['headingFont' => 'DM Sans', 'bodyFont' => 'DM Sans', 'headingWeight' => 600],
                'header' => ['layout' => 'minimal', 'showCta' => false],
                'hero' => ['layout' => 'minimal', 'showCodeCard' => false],
                'projectCardStyle' => 'minimal',
                'buttonStyle' => 'square',
                'contactLayout' => 'stacked',
                'radius' => 6,
            ]),
        ],
        'developer-portfolio' => [
            'name' => 'Developer Portfolio',
            'description' => 'Technical and professional: white, gray and charcoal with electric-blue accents and a code card hero.',
            'defaults' => $tpl([
                'colors' => ['primary' => '#2563eb', 'secondary' => '#0ea5e9', 'background' => '#ffffff', 'surface' => '#f4f6fa', 'text' => '#1e2329', 'muted' => '#5f6b7a', 'border' => '#e3e8ef'],
                'typography' => ['headingFont' => 'Space Grotesk', 'bodyFont' => 'Inter'],
            ]),
        ],
        'creative-studio' => [
            'name' => 'Creative Studio',
            'description' => 'Bold visuals, gradients and lively animations for a design-forward presentation.',
            'defaults' => $tpl([
                'colors' => ['primary' => '#7c3aed', 'secondary' => '#f43f5e', 'background' => '#fffaf5', 'surface' => '#ffffff', 'text' => '#1c1917', 'muted' => '#78716c', 'border' => '#efe6dc'],
                'typography' => ['headingFont' => 'Sora', 'bodyFont' => 'Manrope', 'headingWeight' => 800],
                'header' => ['layout' => 'centered'],
                'hero' => ['layout' => 'centered', 'showCodeCard' => false],
                'projectCardStyle' => 'overlay',
                'buttonStyle' => 'pill',
                'contactLayout' => 'centered',
                'radius' => 22,
            ]),
        ],
        'corporate-professional' => [
            'name' => 'Corporate Professional',
            'description' => 'Business-oriented layout with structured sections, columns footer and restrained navy palette.',
            'defaults' => $tpl([
                'colors' => ['primary' => '#1e3a8a', 'secondary' => '#0284c7', 'background' => '#ffffff', 'surface' => '#f1f5f9', 'text' => '#0f172a', 'muted' => '#475569', 'border' => '#dbe3ec'],
                'typography' => ['headingFont' => 'Montserrat', 'bodyFont' => 'Roboto', 'headingWeight' => 700],
                'footer' => ['layout' => 'columns'],
                'hero' => ['layout' => 'split', 'showCodeCard' => false],
                'sections' => $sections(['hero', 'about', 'services', 'projects', 'clients', 'experience', 'skills', 'askpeds', 'contact']),
                'projectCardStyle' => 'card',
                'buttonStyle' => 'square',
                'radius' => 4,
            ]),
        ],
        'dark-developer' => [
            'name' => 'Dark Developer',
            'description' => 'Charcoal background with electric-blue highlights and monospace accents.',
            'defaults' => $tpl([
                'mode' => 'dark',
                'colors' => ['primary' => '#3b82f6', 'secondary' => '#22d3ee', 'background' => '#0f1115', 'surface' => '#171a21', 'text' => '#e6e8ee', 'muted' => '#9aa3b2', 'border' => '#262b36'],
                'typography' => ['headingFont' => 'JetBrains Mono', 'bodyFont' => 'Inter', 'headingWeight' => 700],
                'projectCardStyle' => 'card',
                'buttonStyle' => 'outline',
                'radius' => 10,
            ]),
        ],
        'personal-brand' => [
            'name' => 'Personal Brand',
            'description' => 'Profile-focused design with a full-width image hero and warm, modern typography.',
            'defaults' => $tpl([
                'colors' => ['primary' => '#0f766e', 'secondary' => '#f59e0b', 'background' => '#fbfbf9', 'surface' => '#ffffff', 'text' => '#1f2937', 'muted' => '#6b7280', 'border' => '#e8e6e1'],
                'typography' => ['headingFont' => 'Playfair Display', 'bodyFont' => 'Poppins', 'headingWeight' => 700],
                'hero' => ['layout' => 'image', 'showCodeCard' => false],
                'sections' => $sections(['hero', 'about', 'services', 'projects', 'skills', 'experience', 'clients', 'askpeds', 'contact']),
                'projectCardStyle' => 'list',
                'buttonStyle' => 'pill',
                'contactLayout' => 'centered',
                'radius' => 16,
            ]),
        ],
    ],
];
