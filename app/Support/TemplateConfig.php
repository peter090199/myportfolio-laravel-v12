<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/**
 * Validates and normalises a template configuration against the template's defaults.
 * Unknown keys are dropped; missing keys fall back to defaults; invalid values raise a 422.
 */
class TemplateConfig
{
    public static function normalize(array $input, array $defaults): array
    {
        $opt = config('portfolio.template_options');
        $errors = [];
        $out = $defaults;

        $pick = function (string $path, $value, callable $valid, string $message) use (&$errors) {
            if (!$valid($value)) {
                $errors["config.$path"] = [$message];
                return false;
            }
            return true;
        };

        $hex = fn ($v) => is_string($v) && preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $v);
        $in = fn (array $list) => fn ($v) => is_string($v) && in_array($v, $list, true);
        $bool = fn ($v) => is_bool($v);
        $text = fn (int $max) => fn ($v) => $v === null || (is_string($v) && mb_strlen($v) <= $max);
        $url = fn ($v) => $v === null || $v === '' || (is_string($v) && strlen($v) <= 2048
            && (preg_match('#^https?://#i', $v) || str_starts_with($v, '/'))
            && !preg_match('/^\s*javascript:/i', $v));

        if (isset($input['mode']) && $pick('mode', $input['mode'], $in($opt['modes']), 'Invalid mode.')) {
            $out['mode'] = $input['mode'];
        }

        foreach ($defaults['colors'] as $k => $_) {
            if (isset($input['colors'][$k]) && $pick("colors.$k", $input['colors'][$k], $hex, 'Must be a hex colour like #2563eb.')) {
                $out['colors'][$k] = strtolower($input['colors'][$k]);
            }
        }

        $t = $input['typography'] ?? [];
        foreach (['headingFont', 'bodyFont'] as $k) {
            if (isset($t[$k]) && $pick("typography.$k", $t[$k], $in($opt['fonts']), 'Unsupported font.')) {
                $out['typography'][$k] = $t[$k];
            }
        }
        if (isset($t['baseSize']) && $pick('typography.baseSize', $t['baseSize'], fn ($v) => is_numeric($v) && $v >= 12 && $v <= 22, 'Base size must be 12-22.')) {
            $out['typography']['baseSize'] = (int) $t['baseSize'];
        }
        if (isset($t['headingWeight']) && $pick('typography.headingWeight', $t['headingWeight'], fn ($v) => in_array((int) $v, [300, 400, 500, 600, 700, 800, 900], true), 'Invalid weight.')) {
            $out['typography']['headingWeight'] = (int) $t['headingWeight'];
        }

        $b = $input['branding'] ?? [];
        if (array_key_exists('logoText', $b) && $pick('branding.logoText', $b['logoText'], $text(40), 'Max 40 characters.')) {
            $out['branding']['logoText'] = $b['logoText'];
        }
        foreach (['logoUrl', 'faviconUrl'] as $k) {
            if (array_key_exists($k, $b) && $pick("branding.$k", $b[$k], $url, 'Must be an http(s) or site-relative URL.')) {
                $out['branding'][$k] = $b[$k] ?: null;
            }
        }

        $h = $input['header'] ?? [];
        if (isset($h['layout']) && $pick('header.layout', $h['layout'], $in($opt['header_layouts']), 'Invalid header layout.')) {
            $out['header']['layout'] = $h['layout'];
        }
        foreach (['sticky', 'showCta', 'showThemeToggle'] as $k) {
            if (isset($h[$k]) && $pick("header.$k", $h[$k], $bool, 'Must be true/false.')) {
                $out['header'][$k] = $h[$k];
            }
        }
        if (array_key_exists('ctaLabel', $h) && $pick('header.ctaLabel', $h['ctaLabel'], $text(40), 'Max 40 characters.')) {
            $out['header']['ctaLabel'] = $h['ctaLabel'];
        }
        if (array_key_exists('ctaLink', $h) && $pick('header.ctaLink', $h['ctaLink'], $url, 'Must be an http(s) or site-relative URL.')) {
            $out['header']['ctaLink'] = $h['ctaLink'];
        }

        $f = $input['footer'] ?? [];
        if (isset($f['layout']) && $pick('footer.layout', $f['layout'], $in($opt['footer_layouts']), 'Invalid footer layout.')) {
            $out['footer']['layout'] = $f['layout'];
        }
        if (array_key_exists('text', $f) && $pick('footer.text', $f['text'], $text(300), 'Max 300 characters.')) {
            $out['footer']['text'] = (string) $f['text'];
        }
        if (isset($f['showSocial']) && $pick('footer.showSocial', $f['showSocial'], $bool, 'Must be true/false.')) {
            $out['footer']['showSocial'] = $f['showSocial'];
        }

        $hero = $input['hero'] ?? [];
        if (isset($hero['layout']) && $pick('hero.layout', $hero['layout'], $in($opt['hero_layouts']), 'Invalid hero layout.')) {
            $out['hero']['layout'] = $hero['layout'];
        }
        if (array_key_exists('backgroundImage', $hero) && $pick('hero.backgroundImage', $hero['backgroundImage'], $url, 'Must be an http(s) or site-relative URL.')) {
            $out['hero']['backgroundImage'] = $hero['backgroundImage'] ?: null;
        }
        if (isset($hero['overlay']) && $pick('hero.overlay', $hero['overlay'], fn ($v) => is_numeric($v) && $v >= 0 && $v <= 1, 'Overlay must be 0-1.')) {
            $out['hero']['overlay'] = round((float) $hero['overlay'], 2);
        }
        if (isset($hero['showCodeCard']) && $pick('hero.showCodeCard', $hero['showCodeCard'], $bool, 'Must be true/false.')) {
            $out['hero']['showCodeCard'] = $hero['showCodeCard'];
        }

        if (isset($input['sections'])) {
            $sections = [];
            $seen = [];
            foreach ((array) $input['sections'] as $i => $s) {
                $key = $s['key'] ?? null;
                if (!in_array($key, $opt['sections'], true) || isset($seen[$key])) {
                    $errors["config.sections.$i"] = ['Unknown or duplicate section.'];
                    continue;
                }
                $seen[$key] = true;
                $sections[] = ['key' => $key, 'visible' => (bool) ($s['visible'] ?? true)];
            }
            // Append any sections the client omitted so none are ever lost.
            foreach ($opt['sections'] as $key) {
                if (!isset($seen[$key])) {
                    $sections[] = ['key' => $key, 'visible' => false];
                }
            }
            $out['sections'] = $sections;
        }

        foreach ([
            'projectCardStyle' => 'project_card_styles',
            'buttonStyle' => 'button_styles',
            'contactLayout' => 'contact_layouts',
        ] as $k => $list) {
            if (isset($input[$k]) && $pick($k, $input[$k], $in($opt[$list]), 'Invalid option.')) {
                $out[$k] = $input[$k];
            }
        }
        if (isset($input['radius']) && $pick('radius', $input['radius'], fn ($v) => is_numeric($v) && $v >= 0 && $v <= 32, 'Radius must be 0-32.')) {
            $out['radius'] = (int) $input['radius'];
        }
        if (isset($input['animations']) && $pick('animations', $input['animations'], $bool, 'Must be true/false.')) {
            $out['animations'] = $input['animations'];
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        return $out;
    }
}
