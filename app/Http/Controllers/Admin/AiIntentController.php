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

class AiIntentController extends ResourceController
{
    protected string $model = AiIntent::class;
    protected array $searchable = ['name', 'label'];
    protected string $orderColumn = 'label';

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->withCount('knowledge');
    }

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'name' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/', Rule::unique('ai_intents', 'name')->ignore($item?->id)],
            'label' => 'required|string|max:120',
            'keywords' => 'nullable|array|max:80',
            'keywords.*' => 'string|max:80',
            'default_response' => 'nullable|string|max:3000',
            'link_label' => 'nullable|string|max:60',
            'link_route' => ['nullable', 'string', 'max:255', 'regex:#^(/|https?://)#'],
            'is_active' => 'boolean',
        ];
    }
}
