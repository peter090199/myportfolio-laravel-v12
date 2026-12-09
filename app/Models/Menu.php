<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Navigation item. Top-level menus have parent_id = null; submenus point at their parent.
 * record_status: 1 = visible, 0 = hidden (existing column, reused).
 */
class Menu extends Model
{
    use HasMediaUrls;

    public const LINK_TYPES = ['normal', 'dropdown', 'content_page', 'project_listing', 'external'];
    public const MAX_DEPTH = 3;

    protected $fillable = [
        'parent_id', 'menu_name', 'label', 'slug', 'icon', 'image_path', 'banner_path',
        'short_description', 'description', 'link_type', 'route', 'url', 'open_in_new_tab',
        'sort_order', 'record_status', 'seo_title', 'seo_description',
    ];

    protected $casts = [
        'open_in_new_tab' => 'boolean',
        'record_status' => 'integer',
        'sort_order' => 'integer',
        'parent_id' => 'integer',
    ];

    protected array $mediaFields = ['image_path', 'banner_path'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Menu::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /** IDs of this menu and every descendant (used to block circular parents). */
    public function descendantIds(): array
    {
        $ids = [];
        $frontier = [$this->id];
        while ($frontier) {
            $children = static::whereIn('parent_id', $frontier)->pluck('id')->all();
            $children = array_values(array_diff($children, $ids));
            $ids = array_merge($ids, $children);
            $frontier = $children;
        }
        return $ids;
    }

    /** Depth of a (would-be) parent chain starting at $parentId. Root = 0. */
    public static function depthOf(?int $parentId): int
    {
        $depth = 0;
        $seen = [];
        while ($parentId && !in_array($parentId, $seen, true)) {
            $seen[] = $parentId;
            $depth++;
            $parentId = static::whereKey($parentId)->value('parent_id');
        }
        return $depth;
    }

    /** Build a nested tree from a flat collection. */
    public static function buildTree($items, ?int $parentId = null): array
    {
        $branch = [];
        foreach ($items->where('parent_id', $parentId)->sortBy([['sort_order', 'asc'], ['id', 'asc']]) as $item) {
            $node = $item->toArray();
            $node['children'] = static::buildTree($items, $item->id);
            $branch[] = $node;
        }
        return $branch;
    }
}
