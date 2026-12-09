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

class ServiceController extends ResourceController
{
    protected string $model = Service::class;
    protected array $searchable = ['title', 'short_description'];
    protected ?string $slugFrom = 'title';

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'title' => 'required|string|max:160',
            'slug' => 'nullable|string|max:160',
            'icon' => 'nullable|string|max:100',
            'image_path' => $this->pathRule(),
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:10000',
            'sort_order' => 'nullable|integer|min:0',
            'is_published' => 'boolean',
        ];
    }
}
