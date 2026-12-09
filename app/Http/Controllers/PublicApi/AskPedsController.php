<?php

namespace App\Http\Controllers\PublicApi;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetting;
use App\Services\AskPeds\AskPedsAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** AskPeds AI — custom rule-based assistant. No account and no external AI API. */
class AskPedsController extends Controller
{
    public function __construct(private AskPedsAiService $ai)
    {
    }

    public function config(): JsonResponse
    {
        return $this->ok($this->ai->config());
    }

    public function chat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => 'required|string|max:500',
            'session_id' => ['required', 'string', 'regex:/^[A-Za-z0-9\-]{16,64}$/'],
        ]);

        if (!(bool) (WebsiteSetting::get('askpeds_enabled', true))) {
            return $this->fail('AskPeds AI is currently offline.', 503);
        }

        return $this->ok($this->ai->reply($data['message'], 'v-' . $data['session_id'], $request->ip(), $request->userAgent()));
    }
}
