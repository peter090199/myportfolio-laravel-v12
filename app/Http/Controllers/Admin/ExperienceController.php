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

class ExperienceController extends ResourceController
{
    protected string $model = Experience::class;
    protected array $searchable = ['title', 'company', 'description'];

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'title' => 'required|string|max:160',
            'company' => 'nullable|string|max:160',
            'location' => 'nullable|string|max:160',
            'employment_type' => 'nullable|string|max:60',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_current' => 'boolean',
            'description' => 'nullable|string|max:5000',
            'technologies' => 'nullable|array|max:30',
            'technologies.*' => 'string|max:60',
            'icon' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'is_published' => 'boolean',
        ];
    }
}
