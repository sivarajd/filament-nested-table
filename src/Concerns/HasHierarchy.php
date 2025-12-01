<?php

namespace SivarajD\FilamentNestedTable\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasHierarchy
{
    /**
     * Maximum allowed nesting depth
     */
    public function getMaxDepth(): int
    {
        return config('filament-nested-table.max_depth', 5);
    }

    /**
     * Get the parent relationship
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(static::class, 'parent_id');
    }

    /**
     * Get the children relationship
     */
    public function children(): HasMany
    {
        return $this->hasMany(static::class, 'parent_id')->orderBy('sort_order');
    }

    /**
     * Scope to get only root level items (no parent)
     */
    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Scope to get items with their descendants for specific parent IDs
     */
    public function scopeWithDescendants(Builder $query, array $parentIds): Builder
    {
        return $query->whereIn('parent_id', $parentIds);
    }

    /**
     * Check if this item has any children
     */
    public function hasChildren(): bool
    {
        return $this->children()->exists();
    }

    /**
     * Get the depth level of this item in the hierarchy
     * 0 = root, 1 = first level child, etc.
     */
    public function getLevel(): int
    {
        $level = 0;
        $current = $this;

        while ($current->parent_id && $level < $this->getMaxDepth()) {
            $current = $current->parent;
            $level++;
        }

        return $level;
    }

    /**
     * Get all descendant IDs (children, grandchildren, etc.)
     */
    public function getAllDescendantIds(): array
    {
        $descendants = [];
        $this->collectDescendantIds($this->id, $descendants);
        return $descendants;
    }

    /**
     * Recursively collect descendant IDs
     */
    protected function collectDescendantIds(int $parentId, array &$descendants, int $currentDepth = 0): void
    {
        if ($currentDepth >= $this->getMaxDepth()) {
            return;
        }

        $children = static::where('parent_id', $parentId)->pluck('id');

        foreach ($children as $childId) {
            $descendants[] = $childId;
            $this->collectDescendantIds($childId, $descendants, $currentDepth + 1);
        }
    }

    /**
     * Check if item can have children (based on max depth)
     */
    public function canHaveChildren(): bool
    {
        return $this->getLevel() < $this->getMaxDepth();
    }

    /**
     * Get all ancestors (parent, grandparent, etc.)
     */
    public function getAncestorIds(): array
    {
        $ancestors = [];
        $current = $this;

        while ($current->parent_id) {
            $ancestors[] = $current->parent_id;
            $current = $current->parent;
        }

        return $ancestors;
    }
}
