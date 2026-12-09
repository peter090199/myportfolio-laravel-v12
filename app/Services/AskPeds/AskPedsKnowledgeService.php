<?php

namespace App\Services\AskPeds;

use App\Models\AiKnowledge;
use App\Models\Client;
use App\Models\Experience;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use App\Models\WebsiteSetting;
use Illuminate\Support\Collection;

/**
 * Retrieves knowledge entries from the database, scores them against a question,
 * and resolves live-content placeholders so answers always reflect the CMS.
 */
class AskPedsKnowledgeService
{
    public const PLACEHOLDERS = [
        '{projects_list}', '{project_count}', '{skills_list}', '{services_list}', '{experience_list}',
        '{clients_list}', '{contact_email}', '{contact_phone}', '{location}', '{site_name}', '{owner_name}',
        '{social_links}',
    ];

    private ?Collection $entries = null;

    public function __construct(private AskPedsIntentService $intents)
    {
    }

    /** Drop the per-request memo so admin edits are picked up immediately. */
    public function flush(): void
    {
        $this->entries = null;
    }

    public function activeEntries(): Collection
    {
        return $this->entries ??= AiKnowledge::with('intent:id,name,link_label,link_route')
            ->where('is_active', true)->get();
    }

    /**
     * Rank entries for a message. Score mixes: query-token coverage, Jaccard overlap,
     * keyword/phrase hits, character similarity to the stored question, intent and priority bonuses.
     *
     * @return array<int, array{entry: AiKnowledge, score: float}>
     */
    public function search(string $message, ?string $intentName = null, ?string $contextIntent = null, array $excludeIds = []): array
    {
        $normalized = $this->intents->normalize($message);
        $qTokens = $this->intents->tokens($message);
        $results = [];

        foreach ($this->activeEntries() as $entry) {
            if (in_array($entry->id, $excludeIds, true)) continue;

            $eTokens = array_values(array_unique(array_merge(
                $this->intents->tokens($entry->question),
                array_map(fn ($k) => $this->intents->stem($this->intents->normalize((string) $k)), array_filter($entry->keywords ?? [], fn ($k) => !str_contains(trim((string) $k), ' ')))
            )));

            $matched = 0;
            foreach ($qTokens as $q) {
                foreach ($eTokens as $e) {
                    if ($this->intents->tokenMatches($q, $e)) { $matched++; break; }
                }
            }
            $coverage = $qTokens ? $matched / count($qTokens) : 0;
            $union = count(array_unique(array_merge($qTokens, $eTokens)));
            $jaccard = $union ? $matched / $union : 0;
            $kwScore = $this->intents->keywordScore($entry->keywords ?? [], $normalized, $qTokens);
            similar_text($normalized, $this->intents->normalize($entry->question), $pct);

            $score = 0.40 * $coverage + 0.15 * $jaccard + 0.30 * $kwScore + 0.15 * ($pct / 100);

            $entryIntent = $entry->intent?->name;
            if ($entryIntent && $entryIntent === $intentName) $score += 0.12;
            if ($entryIntent && $entryIntent === $contextIntent) $score += 0.08;
            $score += min(0.05, $entry->priority * 0.005);

            if ($score > 0.05) {
                $results[] = ['entry' => $entry, 'score' => round(min(1, $score), 3)];
            }
        }

        usort($results, fn ($a, $b) => $b['score'] <=> $a['score']);
        return $results;
    }

    public function suggested(int $limit = 6): Collection
    {
        return AiKnowledge::where('is_active', true)->where('is_suggested', true)
            ->orderByDesc('priority')->orderBy('id')->limit($limit)->pluck('question');
    }

    public function faqs(): Collection
    {
        return AiKnowledge::where('is_active', true)->where('is_faq', true)
            ->orderByDesc('priority')->orderBy('id')->get(['id', 'question', 'answer']);
    }

    /** Replace {placeholders} with live data from the CMS tables. */
    public function resolve(string $answer): string
    {
        if (!str_contains($answer, '{')) {
            return $answer;
        }

        $settings = null;
        $setting = function (string $key) use (&$settings) {
            $settings ??= WebsiteSetting::map();
            return $settings[$key] ?? null;
        };

        $map = [];
        foreach (self::PLACEHOLDERS as $ph) {
            if (!str_contains($answer, $ph)) continue;
            $map[$ph] = match ($ph) {
                '{projects_list}' => $this->listOrNone(Project::where('is_published', true)->orderBy('sort_order')->get()
                    ->map(fn ($p) => $p->name . ($p->category ? " ({$p->category})" : '') . ($p->short_description ? ' — ' . $p->short_description : ''))),
                '{project_count}' => (string) Project::where('is_published', true)->count(),
                '{skills_list}' => $this->inline(Skill::where('is_published', true)->orderBy('sort_order')->pluck('name')),
                '{services_list}' => $this->listOrNone(Service::where('is_published', true)->orderBy('sort_order')->pluck('title')),
                '{experience_list}' => $this->listOrNone(Experience::where('is_published', true)->orderBy('sort_order')->get()
                    ->map(fn ($e) => $e->title . ($e->company ? " — {$e->company}" : '') . ($e->is_current ? ' (current)' : ''))),
                '{clients_list}' => $this->listOrNone(Client::where('is_published', true)->orderBy('sort_order')->pluck('name')),
                '{contact_email}' => (string) ($setting('contact_email') ?: 'the Contact section'),
                '{contact_phone}' => (string) ($setting('contact_phone') ?: 'the Contact section'),
                '{location}' => (string) ($setting('contact_location') ?: 'not listed'),
                '{site_name}' => (string) ($setting('site_name') ?: 'this portfolio'),
                '{owner_name}' => (string) ($setting('owner_name') ?: 'Pedro'),
                '{social_links}' => $this->listOrNone(collect($setting('social_links') ?: [])
                    ->filter(fn ($s) => !empty($s['url']))->map(fn ($s) => ($s['label'] ?? 'Link') . ': ' . $s['url'])),
            };
        }
        return strtr($answer, $map);
    }

    private function listOrNone(Collection $items): string
    {
        $items = $items->filter()->values();
        return $items->isEmpty() ? '(none listed yet)' : "\n• " . $items->implode("\n• ");
    }

    private function inline(Collection $items): string
    {
        $items = $items->filter()->values();
        return $items->isEmpty() ? '(none listed yet)' : $items->implode(', ');
    }
}
