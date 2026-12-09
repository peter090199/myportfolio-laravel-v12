<?php

namespace App\Http\Controllers\Admin;

use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectController extends ResourceController
{
    protected string $model = Project::class;
    protected array $searchable = ['name', 'slug', 'category', 'short_description', 'domain'];
    protected ?string $slugFrom = 'name';
    protected array $with = ['client:id,name,slug', 'images'];

    protected function query(Request $request): Builder
    {
        $q = parent::query($request);
        if ($request->filled('category')) $q->where('category', $request->query('category'));
        if ($request->filled('client_id')) $q->where('client_id', (int) $request->query('client_id'));
        return $q;
    }

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'client_id' => 'nullable|integer|exists:clients,id',
            'name' => 'required|string|max:160',
            'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('projects', 'slug')->ignore($item?->id)],
            'logo_path' => $this->pathRule(),
            'cover_path' => $this->pathRule(),
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:20000',
            'category' => 'nullable|string|max:60',
            'technologies' => 'nullable|array|max:40',
            'technologies.*' => 'string|max:60',
            'features' => 'nullable|array|max:40',
            'features.*' => 'string|max:255',
            'role' => 'nullable|string|max:160',
            'project_url' => $this->urlRule(),
            'github_url' => array_merge($this->urlRule(), ['regex:#^https://(www\.)?github\.com/#i']),
            'domain' => ['nullable', 'string', 'max:253', 'regex:/^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)+$/i'],
            'started_at' => 'nullable|date',
            'completed_at' => 'nullable|date|after_or_equal:started_at',
            'status' => ['nullable', Rule::in(Project::STATUSES)],
            'is_featured' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'is_published' => 'boolean',
            'images' => 'nullable|array|max:40',
            'images.*.path' => array_merge(['required'], array_slice($this->pathRule(), 1)),
            'images.*.caption' => 'nullable|string|max:255',
        ];
    }

    protected function prepare(array $data, Request $request, ?Model $item = null): array
    {
        unset($data['images']);
        $data['status'] = $data['status'] ?? ($item?->status ?? 'completed');
        return $data;
    }

    /** Gallery is replaced wholesale with the submitted ordered list. */
    protected function afterSave(Model $item, Request $request): void
    {
        if (!$request->has('images')) {
            return;
        }
        $item->images()->delete();
        foreach (array_values((array) $request->input('images', [])) as $i => $img) {
            $item->images()->create(['path' => $img['path'], 'caption' => $img['caption'] ?? null, 'sort_order' => $i + 1]);
        }
    }
}
