<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiKnowledge;
use App\Models\AiMessage;
use App\Models\Client;
use App\Models\ContactMessage;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use App\Services\TemplateService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(TemplateService $templates): JsonResponse
    {
        $live = $templates->publicPayload();

        return $this->ok([
            'counts' => [
                'projects' => Project::count(),
                'projects_published' => Project::where('is_published', true)->count(),
                'clients' => Client::count(),
                'services' => Service::count(),
                'skills' => Skill::count(),
                'menus' => Menu::count(),
                'media' => Media::count(),
                'media_bytes' => (int) Media::sum('size'),
                'knowledge' => AiKnowledge::count(),
                'messages_total' => ContactMessage::count(),
                'messages_unread' => ContactMessage::where('is_read', false)->count(),
                'conversations' => AiConversation::count(),
                'ai_questions' => AiMessage::where('role', 'user')->count(),
                'ai_unanswered' => AiMessage::where('role', 'user')->where('was_answered', false)->count(),
            ],
            'live_template' => ['key' => $live['key'], 'name' => $live['name'], 'published_at' => $live['published_at']],
            'recent_messages' => ContactMessage::latest('id')->limit(5)->get(['id', 'name', 'subject', 'status', 'is_read', 'created_at']),
        ]);
    }
}
