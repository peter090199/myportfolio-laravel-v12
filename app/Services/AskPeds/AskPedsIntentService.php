<?php

namespace App\Services\AskPeds;

use App\Models\AiIntent;
use Illuminate\Support\Collection;

/**
 * Text normalisation + rule-based intent recognition.
 * No machine-learning model and no external API: keyword/phrase matching with
 * light stemming and typo tolerance (Levenshtein distance 1).
 */
class AskPedsIntentService
{
    private const STOPWORDS = [
        'a', 'an', 'the', 'is', 'are', 'was', 'were', 'be', 'been', 'am', 'to', 'of', 'and', 'or', 'in', 'on', 'at',
        'for', 'with', 'about', 'me', 'my', 'i', 'you', 'your', 'he', 'his', 'him', 'she', 'her', 'they', 'their',
        'it', 'its', 'this', 'that', 'these', 'those', 'what', 'which', 'who', 'whom', 'how', 'can', 'could', 'do',
        'does', 'did', 'please', 'tell', 'show', 'give', 'know', 'want', 'would', 'like', 'pedro', 'peds', 'yorpo',
        'there', 'any', 'some', 'have', 'has', 'had', 'will', 'shall', 'should', 'may', 'might', 'from', 'by', 'as',
        'so', 'if', 'then', 'than', 'just', 'also', 'too', 'very', 'really', 'much', 'many', 'get', 'see', 'let',
        'us', 'we', 'our', 'here', 'where', 'when', 'why', 'all', 'more', 'else', 'other', 'others', 's',
    ];

    private const FOLLOW_UP = [
        'tell me more', 'more about', 'more details', 'more info', 'what else', 'anything else', 'go on',
        'elaborate', 'explain more', 'and then', 'what about', 'how about', 'details', 'more',
    ];

    private ?Collection $intents = null;

    public function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = str_replace(["'s", '’s', 'c#', '.net', 'c++'], [' ', ' ', 'csharp', 'dotnet', 'cplusplus'], $text);
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text);
        return trim(preg_replace('/\s+/', ' ', $text));
    }

    public function stem(string $word): string
    {
        $len = strlen($word);
        if ($len > 4 && str_ends_with($word, 'ies')) return substr($word, 0, -3) . 'y';
        if ($len > 5 && str_ends_with($word, 'ing')) return substr($word, 0, -3);
        if ($len > 4 && str_ends_with($word, 'ed')) return substr($word, 0, -2);
        if ($len > 4 && preg_match('/(ches|shes|xes|sses)$/', $word)) return substr($word, 0, -2);
        if ($len > 3 && str_ends_with($word, 's') && !str_ends_with($word, 'ss')) return substr($word, 0, -1);
        return $word;
    }

    /** Meaningful, stemmed tokens. */
    public function tokens(string $text): array
    {
        $words = explode(' ', $this->normalize($text));
        $out = [];
        foreach ($words as $w) {
            if ($w === '' || in_array($w, self::STOPWORDS, true)) continue;
            $out[] = $this->stem($w);
        }
        return array_values(array_unique($out));
    }

    /** Exact or typo-tolerant token match. */
    public function tokenMatches(string $a, string $b): bool
    {
        if ($a === $b) return true;
        $min = min(strlen($a), strlen($b));
        if ($min >= 4 && levenshtein($a, $b) <= 1) return true;
        if ($min >= 7 && levenshtein($a, $b) <= 2) return true;
        // prefix match for long words (e.g. "develop" vs "developer")
        return $min >= 6 && (str_starts_with($a, $b) || str_starts_with($b, $a));
    }

    /** Score of keyword list against a message: phrases count double. Returns 0..1 */
    public function keywordScore(array $keywords, string $normalized, array $tokens): float
    {
        $raw = 0.0;
        foreach ($keywords as $kw) {
            $kwNorm = $this->normalize((string) $kw);
            if ($kwNorm === '') continue;
            if (str_contains($kwNorm, ' ')) {
                if (preg_match('/\b' . preg_quote($kwNorm, '/') . '\b/u', $normalized)) $raw += 2;
                continue;
            }
            $kwStem = $this->stem($kwNorm);
            foreach ($tokens as $t) {
                if ($t === $kwStem) { $raw += 1; break; }
                if ($this->tokenMatches($t, $kwStem)) { $raw += 0.6; break; }
            }
        }
        return min(1.0, $raw / 2);
    }

    public function flush(): void
    {
        $this->intents = null;
    }

    public function activeIntents(): Collection
    {
        return $this->intents ??= AiIntent::where('is_active', true)->get();
    }

    /** @return array{0: ?AiIntent, 1: float} */
    public function detect(string $message): array
    {
        $normalized = $this->normalize($message);
        $tokens = $this->tokens($message);
        $best = null;
        $bestScore = 0.0;

        foreach ($this->activeIntents() as $intent) {
            $score = $this->keywordScore($intent->keywords ?? [], $normalized, $tokens);
            if ($score > $bestScore) {
                $best = $intent;
                $bestScore = $score;
            }
        }
        return [$best, round($bestScore, 3)];
    }

    /** Is the message a short follow-up that relies on the previous turn? */
    public function isFollowUp(string $message): bool
    {
        $normalized = $this->normalize($message);
        foreach (self::FOLLOW_UP as $p) {
            if (preg_match('/\b' . preg_quote($p, '/') . '\b/u', $normalized)) return true;
        }
        // e.g. "and?", "why?", "how so" — nothing meaningful left after stopwords.
        return count($this->tokens($message)) === 0 && $normalized !== '';
    }
}
