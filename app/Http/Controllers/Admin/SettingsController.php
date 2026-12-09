<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Key/value website settings grouped as: general, seo, domain, contact, social, content, askpeds.
 * Each key has a validation rule; unknown keys are rejected.
 */
class SettingsController extends Controller
{
    public static function schema(): array
    {
        $url = ['nullable', 'string', 'max:2048', 'url:https,http'];
        $path = ['nullable', 'string', 'max:2048', 'not_regex:/^\s*javascript:/i'];
        $domain = ['nullable', 'string', 'max:253', 'regex:/^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)+$/i'];

        return [
            'general' => [
                'site_name' => ['required', 'string', 'max:120'],
                'owner_name' => ['nullable', 'string', 'max:120'],
                'tagline' => ['nullable', 'string', 'max:200'],
                'logo_path' => $path,
                'favicon_path' => $path,
                'resume_path' => $path,
                'footer_note' => ['nullable', 'string', 'max:300'],
                'availability_text' => ['nullable', 'string', 'max:120'],
            ],
            'seo' => [
                'seo_title' => ['nullable', 'string', 'max:160'],
                'seo_description' => ['nullable', 'string', 'max:320'],
                'seo_keywords' => ['nullable', 'string', 'max:500'],
                'canonical_url' => $url,
                'og_image_path' => $path,
            ],
            'domain' => [
                'primary_domain' => $domain,
                'force_https' => ['nullable', 'boolean'],
                'project_domains' => ['nullable', 'array', 'max:50'],
                'project_domains.*.label' => ['required', 'string', 'max:120'],
                'project_domains.*.url' => ['required', 'string', 'max:2048', 'url:https,http'],
            ],
            'contact' => [
                'contact_email' => ['nullable', 'email', 'max:190'],
                'contact_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-\s]*$/'],
                'contact_location' => ['nullable', 'string', 'max:160'],
                'contact_intro' => ['nullable', 'string', 'max:500'],
            ],
            'social' => [
                'social_links' => ['nullable', 'array', 'max:20'],
                'social_links.*.label' => ['required', 'string', 'max:60'],
                'social_links.*.icon' => ['nullable', 'string', 'max:60'],
                'social_links.*.url' => ['required', 'string', 'max:2048', 'url:https,http'],
            ],
            'content' => [
                'hero_greeting' => ['nullable', 'string', 'max:120'],
                'hero_title' => ['nullable', 'string', 'max:160'],
                'hero_subtitle' => ['nullable', 'string', 'max:500'],
                'hero_roles' => ['nullable', 'array', 'max:10'],
                'hero_roles.*' => ['string', 'max:80'],
                'hero_stack' => ['nullable', 'array', 'max:12'],
                'hero_stack.*' => ['string', 'max:40'],
                'hero_primary_cta_label' => ['nullable', 'string', 'max:40'],
                'hero_primary_cta_link' => ['nullable', 'string', 'max:255'],
                'about_title' => ['nullable', 'string', 'max:120'],
                'about_subtitle' => ['nullable', 'string', 'max:200'],
                'about_body' => ['nullable', 'string', 'max:5000'],
                'about_image_path' => $path,
                'about_highlights' => ['nullable', 'array', 'max:8'],
                'about_highlights.*.title' => ['required', 'string', 'max:80'],
                'about_highlights.*.text' => ['nullable', 'string', 'max:300'],
                'projects_intro' => ['nullable', 'string', 'max:300'],
                'services_intro' => ['nullable', 'string', 'max:300'],
                'clients_intro' => ['nullable', 'string', 'max:300'],
            ],
            'askpeds' => [
                'askpeds_enabled' => ['nullable', 'boolean'],
                'askpeds_welcome' => ['nullable', 'string', 'max:500'],
                'askpeds_fallback' => ['nullable', 'string', 'max:500'],
            ],
        ];
    }

    public function index(): JsonResponse
    {
        $values = WebsiteSetting::map();
        $out = [];
        foreach (static::schema() as $group => $rules) {
            foreach (array_keys($rules) as $key) {
                if (!str_contains($key, '.')) {
                    $out[$group][$key] = $values[$key] ?? null;
                }
            }
        }
        return $this->ok($out);
    }

    public function update(Request $request, string $group): JsonResponse
    {
        $schema = static::schema();
        if (!isset($schema[$group])) {
            return $this->fail('Unknown settings group.', 404);
        }
        $rules = $schema[$group];
        $allowedKeys = array_filter(array_keys($rules), fn ($k) => !str_contains($k, '.'));

        $unknown = array_diff(array_keys($request->all()), $allowedKeys);
        if ($unknown) {
            throw ValidationException::withMessages(['settings' => ['Unknown setting(s): ' . implode(', ', $unknown)]]);
        }

        $data = $request->validate($rules);
        foreach ($allowedKeys as $key) {
            if (array_key_exists($key, $request->all())) {
                WebsiteSetting::updateOrCreate(['key' => $key], ['group' => $group, 'value' => Arr::get($data, $key), 'is_public' => true]);
            }
        }

        return $this->ok(WebsiteSetting::where('group', $group)->get()->mapWithKeys(fn ($s) => [$s->key => $s->value]), 'Settings saved.');
    }
}
