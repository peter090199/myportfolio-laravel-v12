<?php

namespace App\Http\Controllers\PublicApi;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Experience;
use App\Models\Menu;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use App\Models\WebsiteSetting;
use App\Services\AskPeds\AskPedsAiService;
use App\Services\TemplateService;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only public endpoints. Only published / visible content is ever returned,
 * and only the PUBLISHED template configuration (never drafts).
 */
class SiteController extends Controller
{
    /** One request to bootstrap the public site: settings, menus, live template and all section content. */
    public function bootstrap(TemplateService $templates, AskPedsAiService $ai): JsonResponse
    {
        return $this->ok([
            'settings' => $this->publicSettings(),
            'menus' => Menu::buildTree(Menu::where('record_status', 1)->get()->filter(fn ($m) => $this->visibleChain($m))),
            'template' => $templates->publicPayload(),
            'content' => [
                'projects' => $this->projectsQuery()->get()->map(fn ($p) => $this->projectCard($p)),
                'clients' => Client::where('is_published', true)->orderBy('sort_order')->get()->map(fn ($c) => $this->presentClient($c)),
                'skills' => Skill::where('is_published', true)->orderBy('sort_order')->get(['id', 'name', 'category', 'level', 'icon']),
                'experiences' => Experience::where('is_published', true)->orderBy('sort_order')->get(),
                'services' => Service::where('is_published', true)->orderBy('sort_order')->get(),
            ],
            'askpeds' => $ai->config(),
        ]);
    }

    public function projects(Request $request): JsonResponse
    {
        $q = $this->projectsQuery();
        if ($request->filled('category')) {
            $q->where('category', $request->query('category'));
        }
        $perPage = min(max((int) $request->query('per_page', 24), 1), 60);
        $page = $q->paginate($perPage);
        $page->getCollection()->transform(fn ($p) => $this->projectCard($p));
        return $this->ok($page);
    }

    public function project(string $slug): JsonResponse
    {
        $project = Project::with(['images', 'client'])->where('slug', $slug)->where('is_published', true)->firstOrFail();
        $data = $project->toArray();
        $data['client'] = $project->client && $project->client->is_published ? $this->presentClient($project->client) : null;
        $data['related'] = $this->projectsQuery()->where('id', '!=', $project->id)
            ->when($project->category, fn ($q) => $q->where('category', $project->category))->limit(3)->get()
            ->map(fn ($p) => $this->projectCard($p));
        return $this->ok($data);
    }

    /** Content page attached to a menu item (link_type = content_page). */
    public function page(string $slug): JsonResponse
    {
        $menu = Menu::where('slug', $slug)->where('link_type', 'content_page')->where('record_status', 1)->firstOrFail();
        if (!$this->visibleChain($menu)) {
            abort(404);
        }
        return $this->ok($menu->load(['children' => fn ($q) => $q->where('record_status', 1)]));
    }

    private function projectsQuery()
    {
        return Project::with('client:id,name,slug,is_published')->where('is_published', true)
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id');
    }

    private function projectCard(Project $p): array
    {
        return [
            'id' => $p->id, 'name' => $p->name, 'slug' => $p->slug, 'category' => $p->category,
            'short_description' => $p->short_description, 'technologies' => $p->technologies ?? [],
            'status' => $p->status, 'is_featured' => $p->is_featured, 'project_url' => $p->project_url,
            'github_url' => $p->github_url, 'domain' => $p->domain,
            'logo_url' => MediaUrl::make($p->logo_path), 'cover_url' => MediaUrl::make($p->cover_path),
            'client' => $p->client && $p->client->is_published ? ['name' => $p->client->name, 'slug' => $p->client->slug] : null,
        ];
    }

    private function presentClient(Client $c): array
    {
        $data = $c->only(['id', 'name', 'slug', 'description', 'industry', 'location', 'website_url', 'domain']);
        $data['logo_url'] = MediaUrl::make($c->logo_path);
        $data['cover_url'] = MediaUrl::make($c->cover_path);
        // Testimonials are shown only once explicitly approved.
        $data['testimonial'] = $c->testimonial_approved ? $c->testimonial : null;
        $data['testimonial_author'] = $c->testimonial_approved ? $c->testimonial_author : null;
        $data['projects'] = $c->projects()->where('is_published', true)->orderBy('sort_order')->get(['name', 'slug']);
        return $data;
    }

    private function publicSettings(): array
    {
        $s = WebsiteSetting::map(true);
        foreach (['logo_path', 'favicon_path', 'resume_path', 'og_image_path', 'about_image_path'] as $key) {
            $s[preg_replace('/_path$/', '_url', $key)] = MediaUrl::make($s[$key] ?? null);
            unset($s[$key]);
        }
        return $s;
    }

    /** A child is public only if every ancestor is visible too. */
    private function visibleChain(Menu $menu): bool
    {
        $parentId = $menu->parent_id;
        $guard = 0;
        while ($parentId && $guard++ < 10) {
            $parent = Menu::find($parentId);
            if (!$parent || (int) $parent->record_status !== 1) {
                return false;
            }
            $parentId = $parent->parent_id;
        }
        return true;
    }
}
