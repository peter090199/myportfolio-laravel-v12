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

class SkillController extends ResourceController
{
    protected string $model = Skill::class;
    protected array $searchable = ['name', 'category'];

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'name' => 'required|string|max:120',
            'category' => 'nullable|string|max:60',
            'level' => 'nullable|integer|min:0|max:100',
            'icon' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'is_published' => 'boolean',
        ];
    }
}
