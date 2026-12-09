<?php

namespace App\Services\AskPeds;

use App\Models\AiConversation;
use App\Models\AiKnowledge;
use App\Models\AiMessage;
use App\Models\WebsiteSetting;

/**
 * AskPeds AI — a custom RULE-BASED assistant (not a generative model).
 * Pipeline: normalise → intent detection → knowledge similarity search (with
 * conversation context) → threshold decision → placeholder resolution → logging.
 */
class AskPedsAiService
{
    public const ANSWER_THRESHOLD = 0.40;
    public const INTENT_THRESHOLD = 0.50;
    public const RELATED_THRESHOLD = 0.18;

    public function __construct(
        private AskPedsIntentService $intents,
        private AskPedsKnowledgeService $knowledge,
    ) {
    }

    public function config(): array
    {
        $s = WebsiteSetting::map(true);
        return [
            'name' => 'AskPeds AI',
            'kind' => 'rule-based',
            'disclaimer' => 'AskPeds AI is a custom rule-based assistant that answers from this website\'s knowledge base. It is not a generative AI model.',
            'welcome_message' => $s['askpeds_welcome'] ?? "Hi! I'm AskPeds AI. Ask me about Pedro's skills, projects, experience, services or how to get in touch.",
            'suggested_questions' => $this->knowledge->suggested()->all(),
            'enabled' => (bool) ($s['askpeds_enabled'] ?? true),
        ];
    }

    public function reply(string $message, string $sessionId, ?string $ip, ?string $userAgent): array
    {
        $message = trim(mb_substr($message, 0, 500));
        $this->intents->flush();
        $this->knowledge->flush();

        $conversation = AiConversation::firstOrCreate(
            ['session_id' => $sessionId],
            ['ip_hash' => $ip ? hash('sha256', $ip . config('app.key')) : null, 'user_agent' => mb_substr((string) $userAgent, 0, 500)]
        );

        [$intent, $intentScore] = $this->intents->detect($message);
        $isFollowUp = $this->intents->isFollowUp($message);
        $contextIntent = $isFollowUp ? $conversation->last_intent : null;

        // For "tell me more"-style follow-ups, avoid repeating the previous answer.
        $exclude = ($isFollowUp && $conversation->last_knowledge_id) ? [$conversation->last_knowledge_id] : [];
        $ranked = $this->knowledge->search($message, $intent?->name, $contextIntent, $exclude);

        // Pure follow-up with no new topic: continue within the previous intent.
        if ($isFollowUp && $contextIntent && (!$ranked || $ranked[0]['score'] < self::ANSWER_THRESHOLD)) {
            $sameTopic = array_values(array_filter($ranked, fn ($r) => $r['entry']->intent?->name === $contextIntent));
            if (!$sameTopic) {
                $sameTopic = AiKnowledge::with('intent')->where('is_active', true)
                    ->whereHas('intent', fn ($q) => $q->where('name', $contextIntent))
                    ->whereNotIn('id', $exclude)->orderByDesc('priority')->limit(1)->get()
                    ->map(fn ($e) => ['entry' => $e, 'score' => self::ANSWER_THRESHOLD])->all();
            }
            if ($sameTopic) {
                $sameTopic[0]['score'] = max($sameTopic[0]['score'], self::ANSWER_THRESHOLD);
                $ranked = array_merge([$sameTopic[0]], array_filter($ranked, fn ($r) => $r['entry']->id !== $sameTopic[0]['entry']->id));
            }
        }

        $best = $ranked[0] ?? null;
        $answered = true;
        $knowledgeId = null;
        $links = [];
        $usedIntent = $intent?->name;

        if ($best && $best['score'] >= self::ANSWER_THRESHOLD) {
            $entry = $best['entry'];
            $text = $this->knowledge->resolve($entry->answer);
            $knowledgeId = $entry->id;
            $confidence = $best['score'];
            $usedIntent = $entry->intent?->name ?? $usedIntent;
            $entry->increment('hits');
            $link = $this->link($entry->link_label, $entry->link_route) ?? $this->link($entry->intent?->link_label, $entry->intent?->link_route);
            if ($link) $links[] = $link;
        } elseif ($intent && $intentScore >= self::INTENT_THRESHOLD && $intent->default_response) {
            $text = $this->knowledge->resolve($intent->default_response);
            $confidence = $intentScore;
            $link = $this->link($intent->link_label, $intent->link_route);
            if ($link) $links[] = $link;
        } else {
            $answered = false;
            $confidence = $best['score'] ?? 0;
            $usedIntent = null;
            $text = WebsiteSetting::get('askpeds_fallback')
                ?: "I'm not sure about that one. I can answer questions about Pedro's skills, projects, experience, services and how to contact him — or you can send a message through the Contact section.";
            $links[] = ['label' => 'Contact', 'route' => '/#contact'];
        }

        // Related questions: next-best distinct matches, else suggested questions.
        $related = collect($ranked)
            ->filter(fn ($r) => $r['score'] >= self::RELATED_THRESHOLD && $r['entry']->id !== $knowledgeId)
            ->take(3)->map(fn ($r) => $r['entry']->question)->values();
        if ($related->count() < 3) {
            $related = $related->merge($this->knowledge->suggested(6)->reject(fn ($q) => $related->contains($q)))->unique()->take(3)->values();
        }

        AiMessage::create(['conversation_id' => $conversation->id, 'role' => 'user', 'text' => $message, 'intent' => $usedIntent, 'confidence' => $confidence, 'was_answered' => $answered, 'knowledge_id' => $knowledgeId]);
        AiMessage::create(['conversation_id' => $conversation->id, 'role' => 'bot', 'text' => $text, 'intent' => $usedIntent, 'knowledge_id' => $knowledgeId, 'confidence' => $confidence, 'was_answered' => $answered]);

        $conversation->update([
            'last_intent' => $usedIntent ?? $conversation->last_intent,
            'last_knowledge_id' => $knowledgeId ?? $conversation->last_knowledge_id,
            'message_count' => $conversation->message_count + 2,
        ]);

        return [
            'reply' => $text,
            'intent' => $usedIntent,
            'confidence' => round((float) $confidence, 3),
            'answered' => $answered,
            'links' => $links,
            'related_questions' => $related->all(),
        ];
    }

    private function link(?string $label, ?string $route): ?array
    {
        return $route ? ['label' => $label ?: 'Open', 'route' => $route] : null;
    }
}
