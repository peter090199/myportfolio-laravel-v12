<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiKnowledge;
use App\Models\AiMessage;
use App\Services\AskPeds\AskPedsAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiAnalyticsController extends Controller
{
    public function summary(): JsonResponse
    {
        $questions = AiMessage::where('role', 'user');
        $total = (clone $questions)->count();
        $answered = (clone $questions)->where('was_answered', true)->count();

        return $this->ok([
            'conversations' => AiConversation::count(),
            'questions' => $total,
            'answered' => $answered,
            'answer_rate' => $total ? round($answered / $total * 100, 1) : 0,
            'top_intents' => AiMessage::where('role', 'user')->whereNotNull('intent')
                ->select('intent', DB::raw('count(*) as total'))->groupBy('intent')->orderByDesc('total')->limit(10)->get(),
            'top_knowledge' => AiKnowledge::where('hits', '>', 0)->orderByDesc('hits')->limit(10)->get(['id', 'question', 'hits']),
            'unanswered' => AiMessage::where('role', 'user')->where('was_answered', false)
                ->select('text', DB::raw('count(*) as total'), DB::raw('max(created_at) as last_asked'))
                ->groupBy('text')->orderByDesc('total')->limit(25)->get(),
            'daily' => AiMessage::where('role', 'user')->where('created_at', '>=', now()->subDays(14))
                ->select(DB::raw('DATE(created_at) as day'), DB::raw('count(*) as total'))->groupBy('day')->orderBy('day')->get(),
        ]);
    }

    public function conversations(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        return $this->ok(AiConversation::latest('updated_at')->paginate($perPage));
    }

    public function conversation(int $id): JsonResponse
    {
        return $this->ok(AiConversation::with('messages')->findOrFail($id));
    }

    public function destroyConversation(int $id): JsonResponse
    {
        AiConversation::findOrFail($id)->delete();
        return $this->ok(null, 'Conversation deleted.');
    }

    /** Admin-side test console: same engine, isolated session so analytics stay meaningful. */
    public function test(Request $request, AskPedsAiService $ai): JsonResponse
    {
        $data = $request->validate(['message' => 'required|string|max:500']);
        $session = 'admin-test-' . $request->user()->id;
        $reply = $ai->reply($data['message'], $session, null, 'admin-console');
        // Keep the conversation (for follow-up context) but don't let test questions skew visitor analytics.
        $conversation = AiConversation::where('session_id', $session)->first();
        if ($conversation) {
            AiMessage::where('conversation_id', $conversation->id)->delete();
        }
        return $this->ok($reply);
    }
}
