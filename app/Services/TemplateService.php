<?php

namespace App\Services;

use App\Models\PublishedTemplate;
use App\Models\TemplateSetting;
use App\Models\WebsiteTemplate;
use App\Support\TemplateConfig;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Draft / publish / rollback workflow for website templates.
 * - Drafts live in template_settings (one per template) and are never served publicly.
 * - The live design is the published_template row with is_current = true.
 * - Rollback re-publishes an earlier history entry as a new current row (history stays linear).
 */
class TemplateService
{
    /** Copy the config registry into website_templates (idempotent). */
    public function syncRegistry(): void
    {
        foreach (config('portfolio.templates') as $key => $tpl) {
            WebsiteTemplate::updateOrCreate(
                ['key' => $key],
                ['name' => $tpl['name'], 'description' => $tpl['description'], 'defaults' => $tpl['defaults'], 'is_available' => true]
            );
        }
        WebsiteTemplate::whereNotIn('key', array_keys(config('portfolio.templates')))->update(['is_available' => false]);
    }

    public function findOrFail(string $key): WebsiteTemplate
    {
        return WebsiteTemplate::where('key', $key)->where('is_available', true)->firstOrFail();
    }

    public function draftFor(WebsiteTemplate $template): array
    {
        $draft = $template->draft?->draft_config;
        // Re-normalise so drafts created before a new option existed still get every key.
        return $draft ? TemplateConfig::normalize($draft, $template->defaults) : $template->defaults;
    }

    public function saveDraft(WebsiteTemplate $template, array $config, ?int $userId): array
    {
        $normalized = TemplateConfig::normalize($config, $template->defaults);
        TemplateSetting::updateOrCreate(
            ['website_template_id' => $template->id],
            ['draft_config' => $normalized, 'updated_by' => $userId]
        );
        return $normalized;
    }

    public function resetDraft(WebsiteTemplate $template, ?int $userId): array
    {
        TemplateSetting::updateOrCreate(
            ['website_template_id' => $template->id],
            ['draft_config' => $template->defaults, 'updated_by' => $userId]
        );
        return $template->defaults;
    }

    public function publish(WebsiteTemplate $template, ?int $userId, ?string $note = null): PublishedTemplate
    {
        $config = $this->draftFor($template);

        return DB::transaction(function () use ($template, $config, $userId, $note) {
            PublishedTemplate::where('is_current', true)->lockForUpdate()->update(['is_current' => false]);
            return PublishedTemplate::create([
                'website_template_id' => $template->id,
                'config' => $config,
                'is_current' => true,
                'note' => $note,
                'published_by' => $userId,
                'published_at' => now(),
            ]);
        });
    }

    /** Roll back to a specific history entry, or (default) to the one published before the current. */
    public function rollback(?int $historyId, ?int $userId): PublishedTemplate
    {
        $current = $this->current();
        $target = $historyId
            ? PublishedTemplate::findOrFail($historyId)
            : PublishedTemplate::when($current, fn ($q) => $q->where('id', '<', $current->id))->orderByDesc('id')->first();

        if (!$target) {
            throw ValidationException::withMessages(['history' => ['There is no earlier published version to roll back to.']]);
        }
        if ($current && $target->id === $current->id) {
            throw ValidationException::withMessages(['history' => ['That version is already live.']]);
        }

        return DB::transaction(function () use ($target, $userId) {
            PublishedTemplate::where('is_current', true)->lockForUpdate()->update(['is_current' => false]);
            return PublishedTemplate::create([
                'website_template_id' => $target->website_template_id,
                'config' => $target->config,
                'is_current' => true,
                'note' => 'Rollback to version #' . $target->id,
                'published_by' => $userId,
                'published_at' => now(),
            ]);
        });
    }

    public function current(): ?PublishedTemplate
    {
        return PublishedTemplate::with('template:id,key,name')->where('is_current', true)->latest('id')->first();
    }

    /** What the public site renders: the live template, or the registry default if nothing is published yet. */
    public function publicPayload(): array
    {
        $current = $this->current();
        if ($current && $current->template) {
            return ['key' => $current->template->key, 'name' => $current->template->name, 'config' => $current->config, 'published_at' => $current->published_at];
        }
        $key = config('portfolio.default_template');
        $tpl = config("portfolio.templates.$key");
        return ['key' => $key, 'name' => $tpl['name'], 'config' => $tpl['defaults'], 'published_at' => null];
    }
}
