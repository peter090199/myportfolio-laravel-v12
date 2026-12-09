<?php

namespace App\Http\Controllers\Admin;

use App\Models\AiIntent;
use App\Models\AiKnowledge;
use App\Models\Client;
use App\Models\Experience;
use App\Models\Service;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AiKnowledgeController extends ResourceController
{
    protected string $model = AiKnowledge::class;
    protected array $searchable = ['question', 'answer'];
    protected string $orderColumn = 'intent_id';
    protected array $with = ['intent:id,name,label'];

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        $q = parent::query($request);
        if ($request->filled('intent_id')) $q->where('intent_id', (int) $request->query('intent_id'));
        if ($request->filled('faq')) $q->where('is_faq', filter_var($request->query('faq'), FILTER_VALIDATE_BOOLEAN));
        return $q;
    }

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'intent_id' => 'nullable|integer|exists:ai_intents,id',
            'question' => 'required|string|max:255',
            'answer' => 'required|string|max:5000',
            'keywords' => 'nullable|array|max:60',
            'keywords.*' => 'string|max:80',
            'is_faq' => 'boolean',
            'is_suggested' => 'boolean',
            'link_label' => 'nullable|string|max:60',
            'link_route' => ['nullable', 'string', 'max:255', 'regex:#^(/|https?://)#'],
            'priority' => 'nullable|integer|min:0|max:100',
            'is_active' => 'boolean',
        ];
    }
}
