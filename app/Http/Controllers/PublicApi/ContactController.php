<?php

namespace App\Http\Controllers\PublicApi;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public contact form. Spam protection: rate limiting (route), a honeypot field
 * ("website" must stay empty), a minimum fill time, link-count and duplicate checks.
 */
class ContactController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:120',
            'email' => 'required|email:filter|max:190',
            'subject' => 'nullable|string|max:190',
            'message' => 'required|string|min:10|max:5000',
            'website' => 'nullable|string|max:0',          // honeypot
            'started_at' => 'nullable|integer',            // ms timestamp when the form was rendered
        ], [
            'website.max' => 'Your message could not be sent.',
        ]);

        $ipHash = hash('sha256', $request->ip() . config('app.key'));
        $looksLikeSpam =
            (isset($data['started_at']) && (now()->getTimestampMs() - (int) $data['started_at']) < 3000)
            || preg_match_all('#https?://#i', $data['message']) > 3;

        $duplicate = ContactMessage::where('ip_hash', $ipHash)->where('message', $data['message'])
            ->where('created_at', '>=', now()->subDay())->exists();

        if (!$duplicate) {
            ContactMessage::create([
                'name' => strip_tags($data['name']),
                'email' => $data['email'],
                'subject' => isset($data['subject']) ? strip_tags($data['subject']) : null,
                'message' => strip_tags($data['message']),
                'status' => $looksLikeSpam ? 'spam' : 'new',
                'ip_hash' => $ipHash,
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            ]);
        }

        // Identical response either way so bots learn nothing.
        return $this->ok(null, "Thanks for reaching out! Your message has been sent and I'll get back to you soon.", 201);
    }
}
