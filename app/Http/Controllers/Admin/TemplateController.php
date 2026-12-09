<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PublishedTemplate;
use App\Models\WebsiteTemplate;
use App\Services\TemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TemplateController extends Controller
{
    public function __construct(private TemplateService $templates)
    {
    }

    /** Gallery: every available template with draft status and which one is live. */
    public function index(): JsonResponse
    {
        $current = $this->templates->current();
        $list = WebsiteTemplate::with('draft:id,website_template_id,updated_at')->where('is_available', true)->orderBy('id')->get()
            ->map(fn ($t) => [
                'key' => $t->key,
                'name' => $t->name,
                'description' => $t->description,
                'defaults' => $t->defaults,
                'has_draft' => (bool) $t->draft,
                'draft_updated_at' => $t->draft?->updated_at,
                'is_live' => $current?->website_template_id === $t->id,
            ]);

        return $this->ok([
            'templates' => $list,
            'live' => $current ? ['key' => $current->template?->key, 'published_at' => $current->published_at, 'id' => $current->id] : null,
            'options' => config('portfolio.template_options'),
        ]);
    }

    public function draft(string $key): JsonResponse
    {
        $tpl = $this->templates->findOrFail($key);
        return $this->ok(['key' => $tpl->key, 'name' => $tpl->name, 'config' => $this->templates->draftFor($tpl), 'defaults' => $tpl->defaults]);
    }

    public function saveDraft(Request $request, string $key): JsonResponse
    {
        $request->validate(['config' => 'required|array']);
        $tpl = $this->templates->findOrFail($key);
        $config = $this->templates->saveDraft($tpl, $request->input('config'), $request->user()->id);
        return $this->ok(['key' => $tpl->key, 'config' => $config], 'Draft saved. It is not public until you publish.');
    }

    public function reset(Request $request, string $key): JsonResponse
    {
        $tpl = $this->templates->findOrFail($key);
        return $this->ok(['key' => $tpl->key, 'config' => $this->templates->resetDraft($tpl, $request->user()->id)], 'Draft reset to template defaults.');
    }

    /** Publishing requires explicit confirmation: { confirm: true }. */
    public function publish(Request $request, string $key): JsonResponse
    {
        $request->validate(['confirm' => 'required|accepted', 'note' => 'nullable|string|max:255']);
        $tpl = $this->templates->findOrFail($key);
        if ($request->has('config')) {
            $this->templates->saveDraft($tpl, (array) $request->input('config'), $request->user()->id);
        }
        $published = $this->templates->publish($tpl, $request->user()->id, $request->input('note'));
        return $this->ok($published->load('template:id,key,name'), "“{$tpl->name}” is now live.");
    }

    public function history(): JsonResponse
    {
        $rows = PublishedTemplate::with(['template:id,key,name', 'publisher:id,username,email'])
            ->latest('id')->limit(50)->get(['id', 'website_template_id', 'is_current', 'note', 'published_by', 'published_at']);
        return $this->ok($rows);
    }

    public function rollback(Request $request): JsonResponse
    {
        $data = $request->validate(['confirm' => 'required|accepted', 'history_id' => 'nullable|integer|exists:published_template,id']);
        $published = $this->templates->rollback($data['history_id'] ?? null, $request->user()->id);
        return $this->ok($published->load('template:id,key,name'), 'Rolled back successfully.');
    }
}
