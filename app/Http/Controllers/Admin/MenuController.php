<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MenuController extends Controller
{
    /** Full tree including hidden items (admin view). */
    public function index(): JsonResponse
    {
        return $this->ok(Menu::buildTree(Menu::all()));
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok(Menu::findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $this->guardParent(null, $data['parent_id'] ?? null);
        $data['sort_order'] = $data['sort_order'] ?? ((int) Menu::where('parent_id', $data['parent_id'] ?? null)->max('sort_order') + 1);
        $menu = Menu::create($data);
        return $this->ok($menu, 'Menu created.', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $menu = Menu::findOrFail($id);
        $data = $this->validated($request, $menu);
        $this->guardParent($menu, $data['parent_id'] ?? null);
        $menu->update($data);
        return $this->ok($menu->fresh(), 'Menu updated.');
    }

    /** Deleting a menu moves its children up to the deleted menu's parent. */
    public function destroy(int $id): JsonResponse
    {
        $menu = Menu::findOrFail($id);
        DB::transaction(function () use ($menu) {
            Menu::where('parent_id', $menu->id)->update(['parent_id' => $menu->parent_id]);
            $menu->delete();
        });
        return $this->ok(null, 'Menu deleted.');
    }

    /**
     * Drag-and-drop save. Body: { items: [{ id, parent_id, sort_order }, ...] }
     * Every move is checked for cycles and depth before anything is written.
     */
    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|exists:menus,id',
            'items.*.parent_id' => 'nullable|integer|exists:menus,id',
            'items.*.sort_order' => 'required|integer|min:0',
        ]);

        // Simulate the resulting parent map to detect cycles across the whole batch.
        $parents = Menu::pluck('parent_id', 'id')->all();
        foreach ($data['items'] as $item) {
            $parents[$item['id']] = $item['parent_id'] ?? null;
        }
        foreach (array_keys($parents) as $id) {
            $seen = [];
            $cursor = $id;
            $depth = 0;
            while ($cursor !== null) {
                if (isset($seen[$cursor])) {
                    throw ValidationException::withMessages(['items' => ['This arrangement would create a circular menu relationship.']]);
                }
                $seen[$cursor] = true;
                $cursor = $parents[$cursor] ?? null;
                $depth++;
            }
            if ($depth > Menu::MAX_DEPTH) {
                throw ValidationException::withMessages(['items' => ['Menus can be nested at most ' . Menu::MAX_DEPTH . ' levels deep.']]);
            }
        }

        DB::transaction(function () use ($data) {
            foreach ($data['items'] as $item) {
                Menu::whereKey($item['id'])->update(['parent_id' => $item['parent_id'] ?? null, 'sort_order' => $item['sort_order']]);
            }
        });

        return $this->ok(Menu::buildTree(Menu::all()), 'Menu order saved.');
    }

    private function validated(Request $request, ?Menu $menu = null): array
    {
        $data = $request->validate([
            'parent_id' => 'nullable|integer|exists:menus,id',
            'menu_name' => 'required|string|max:120',
            'label' => 'nullable|string|max:120',
            'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('menus', 'slug')->ignore($menu?->id)],
            'icon' => 'nullable|string|max:100',
            'image_path' => ['nullable', 'string', 'max:2048', 'not_regex:/^\s*javascript:/i'],
            'banner_path' => ['nullable', 'string', 'max:2048', 'not_regex:/^\s*javascript:/i'],
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:20000',
            'link_type' => ['required', Rule::in(Menu::LINK_TYPES)],
            'route' => ['nullable', 'string', 'max:255', 'regex:#^/[A-Za-z0-9\-._~/?=&\#%]*$#'],
            'url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'open_in_new_tab' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'record_status' => 'nullable|integer|in:0,1',
            'seo_title' => 'nullable|string|max:160',
            'seo_description' => 'nullable|string|max:500',
        ]);

        // Link-type specific requirements.
        $type = $data['link_type'];
        if ($type === 'external' && empty($data['url'])) {
            throw ValidationException::withMessages(['url' => ['External links require a URL (http or https).']]);
        }
        if ($type === 'normal' && empty($data['route'])) {
            throw ValidationException::withMessages(['route' => ['Normal links require an internal route, e.g. /#projects or /projects.']]);
        }
        if ($type === 'content_page') {
            $data['slug'] = $data['slug'] ?? null ?: $this->uniqueSlug($data['menu_name'], $menu);
            $data['route'] = '/page/' . $data['slug'];
        }
        if ($type === 'project_listing') {
            $data['route'] = $data['route'] ?? null ?: '/projects';
        }
        if ($type === 'dropdown') {
            $data['route'] = null;
            $data['url'] = null;
        }
        $data['record_status'] = $data['record_status'] ?? ($menu?->record_status ?? 1);
        return $data;
    }

    private function uniqueSlug(string $name, ?Menu $menu): string
    {
        $base = Str::slug($name) ?: 'page';
        $slug = $base;
        $i = 2;
        while (Menu::where('slug', $slug)->when($menu, fn ($q) => $q->whereKeyNot($menu->id))->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    private function guardParent(?Menu $menu, ?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }
        if ($menu && ($parentId === $menu->id || in_array($parentId, $menu->descendantIds(), true))) {
            throw ValidationException::withMessages(['parent_id' => ['A menu cannot be its own parent or be placed under one of its submenus.']]);
        }
        // depth of new parent chain + this node + its deepest subtree
        $subtreeDepth = $menu ? $this->subtreeDepth($menu->id) : 0;
        if (Menu::depthOf($parentId) + 1 + $subtreeDepth > Menu::MAX_DEPTH) {
            throw ValidationException::withMessages(['parent_id' => ['Menus can be nested at most ' . Menu::MAX_DEPTH . ' levels deep.']]);
        }
    }

    private function subtreeDepth(int $id): int
    {
        $children = Menu::where('parent_id', $id)->pluck('id');
        $max = 0;
        foreach ($children as $child) {
            $max = max($max, 1 + $this->subtreeDepth($child));
        }
        return $max;
    }
}
