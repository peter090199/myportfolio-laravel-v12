<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Shared admin CRUD: paginated list with search, show, store, update, destroy, reorder.
 * Subclasses declare the model, validation rules and searchable columns.
 */
abstract class ResourceController extends Controller
{
    /** @var class-string<Model> */
    protected string $model;
    protected array $searchable = [];
    protected string $orderColumn = 'sort_order';
    protected ?string $slugFrom = null; // e.g. 'name' => auto-generate unique `slug`
    protected array $with = [];

    abstract protected function rules(Request $request, ?Model $item = null): array;

    protected function query(Request $request): Builder
    {
        return $this->model::query()->with($this->with);
    }

    /** Hook to transform validated data before saving. */
    protected function prepare(array $data, Request $request, ?Model $item = null): array
    {
        return $data;
    }

    /** Hook after save (e.g. sync related rows). */
    protected function afterSave(Model $item, Request $request): void
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->query($request);

        if (($term = trim((string) $request->query('search'))) !== '' && $this->searchable) {
            $query->where(function ($q) use ($term) {
                foreach ($this->searchable as $col) {
                    $q->orWhere($col, 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%');
                }
            });
        }
        if ($request->filled('published')) {
            $query->where('is_published', filter_var($request->query('published'), FILTER_VALIDATE_BOOLEAN));
        }

        $query->orderBy($this->orderColumn)->orderBy('id');
        $perPage = min(max((int) $request->query('per_page', 50), 1), 200);

        return $this->ok($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok($this->model::with($this->with)->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->prepare($request->validate($this->rules($request)), $request);
        $data = $this->withSlug($data);
        if (in_array('sort_order', (new $this->model)->getFillable(), true) && !isset($data['sort_order'])) {
            $data['sort_order'] = (int) $this->model::max('sort_order') + 1;
        }
        $item = $this->model::create($data);
        $this->afterSave($item, $request);

        return $this->ok($item->fresh($this->with), 'Created successfully.', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $item = $this->model::findOrFail($id);
        $data = $this->prepare($request->validate($this->rules($request, $item)), $request, $item);
        $data = $this->withSlug($data, $item);
        $item->update($data);
        $this->afterSave($item, $request);

        return $this->ok($item->fresh($this->with), 'Updated successfully.');
    }

    public function destroy(int $id): JsonResponse
    {
        $this->model::findOrFail($id)->delete();
        return $this->ok(null, 'Deleted successfully.');
    }

    /** Body: { ids: [3, 1, 2] } — sets sort_order by array position. */
    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);
        foreach ($data['ids'] as $i => $id) {
            $this->model::whereKey($id)->update(['sort_order' => $i + 1]);
        }
        return $this->ok(null, 'Order saved.');
    }

    protected function withSlug(array $data, ?Model $item = null): array
    {
        if (!$this->slugFrom) {
            return $data;
        }
        // Partial updates (e.g. publish toggle) must never silently change an existing URL.
        if ($item && !array_key_exists('slug', $data)) {
            return $data;
        }
        $base = Str::slug($data['slug'] ?? '') ?: Str::slug($data[$this->slugFrom] ?? $item?->{$this->slugFrom} ?? '');
        if ($base === '') {
            $base = Str::random(8);
        }
        $slug = $base;
        $i = 2;
        while ($this->model::where('slug', $slug)->when($item, fn ($q) => $q->whereKeyNot($item->getKey()))->exists()) {
            $slug = $base . '-' . $i++;
        }
        $data['slug'] = $slug;
        return $data;
    }

    /** Common validation helpers */
    protected function urlRule(): array
    {
        return ['nullable', 'string', 'max:2048', 'url:http,https'];
    }

    protected function pathRule(): array
    {
        // media path (relative to public disk) or http(s) URL or site-relative path
        return ['nullable', 'string', 'max:2048', 'not_regex:/^\s*javascript:/i', 'not_regex:/\.\.\//'];
    }
}
