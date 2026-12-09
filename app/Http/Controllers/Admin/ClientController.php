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

class ClientController extends ResourceController
{
    protected string $model = Client::class;
    protected array $searchable = ['name', 'industry', 'location', 'domain'];
    protected ?string $slugFrom = 'name';

    protected function query(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->withCount('projects');
    }

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'name' => 'required|string|max:160',
            'slug' => 'nullable|string|max:160',
            'logo_path' => $this->pathRule(),
            'cover_path' => $this->pathRule(),
            'description' => 'nullable|string|max:5000',
            'industry' => 'nullable|string|max:120',
            'location' => 'nullable|string|max:160',
            'website_url' => $this->urlRule(),
            'domain' => ['nullable', 'string', 'max:253', 'regex:/^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)+$/i'],
            'testimonial' => 'nullable|string|max:2000',
            'testimonial_author' => 'nullable|string|max:160',
            'testimonial_approved' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'is_published' => 'boolean',
            'project_ids' => 'nullable|array',
            'project_ids.*' => 'integer|exists:projects,id',
        ];
    }

    protected function prepare(array $data, Request $request, ?Model $item = null): array
    {
        unset($data['project_ids']);
        return $data;
    }

    /** Associate projects with this client (project.client_id). */
    protected function afterSave(Model $item, Request $request): void
    {
        if ($request->has('project_ids')) {
            $ids = (array) $request->input('project_ids', []);
            \App\Models\Project::where('client_id', $item->id)->whereNotIn('id', $ids)->update(['client_id' => null]);
            \App\Models\Project::whereIn('id', $ids)->update(['client_id' => $item->id]);
        }
    }

    public function show(int $id): \Illuminate\Http\JsonResponse
    {
        $client = Client::with('projects:id,name,slug,client_id')->findOrFail($id);
        $data = $client->toArray();
        $data['project_ids'] = $client->projects->pluck('id');
        return $this->ok($data);
    }
}
