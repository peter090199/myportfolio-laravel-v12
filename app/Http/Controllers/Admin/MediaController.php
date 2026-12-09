<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MediaController extends Controller
{
    public function __construct(private MediaService $media)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $q = Media::query()->latest('id');
        if ($request->filled('category')) {
            $q->where('category', $request->query('category'));
        }
        if (($term = trim((string) $request->query('search'))) !== '') {
            $q->where(fn ($w) => $w->where('original_name', 'like', "%$term%")->orWhere('alt_text', 'like', "%$term%"));
        }
        $perPage = min(max((int) $request->query('per_page', 24), 1), 100);
        return $this->ok($q->paginate($perPage));
    }

    public function categories(): JsonResponse
    {
        $used = Media::query()->distinct()->pluck('category')->all();
        return $this->ok(array_values(array_unique(array_merge(config('portfolio.media.categories'), $used))));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->fileRules() + [
            'category' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9\-]+$/'],
            'alt_text' => 'nullable|string|max:255',
        ]);
        $item = $this->media->store($request->file('file'), $data['category'] ?? 'general', $data['alt_text'] ?? null, $request->user()->id);
        return $this->ok($item, 'Image uploaded.', 201);
    }

    /** Update metadata (alt text / category). */
    public function update(Request $request, int $id): JsonResponse
    {
        $item = Media::findOrFail($id);
        $item->update($request->validate([
            'category' => ['sometimes', 'string', 'max:60', 'regex:/^[a-z0-9\-]+$/'],
            'alt_text' => 'nullable|string|max:255',
        ]));
        return $this->ok($item, 'Media updated.');
    }

    /** Replace the file but keep the same media record. */
    public function replace(Request $request, int $id): JsonResponse
    {
        $item = Media::findOrFail($id);
        $request->validate($this->fileRules());
        return $this->ok($this->media->replace($item, $request->file('file')), 'Image replaced.');
    }

    public function destroy(int $id): JsonResponse
    {
        $this->media->delete(Media::findOrFail($id));
        return $this->ok(null, 'Image deleted.');
    }

    private function fileRules(): array
    {
        return ['file' => [
            'required', 'file', 'image',
            'mimes:' . implode(',', config('portfolio.media.mimes')),
            'mimetypes:image/jpeg,image/png,image/webp',
            'max:' . config('portfolio.media.max_kb'),
            Rule::dimensions()->maxWidth(10000)->maxHeight(10000),
        ]];
    }
}
