<?php

namespace SivarajD\FilamentNestedTable\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait HasNestedTableState
{
    /**
     * Array of expanded row IDs
     */
    public array $expandedRows = [];

    /**
     * Get all expanded row IDs
     */
    public function getExpandedRows(): array
    {
        return $this->expandedRows;
    }

    /**
     * Check if a specific row is expanded
     */
    public function isRowExpanded(int $rowId): bool
    {
        return in_array($rowId, $this->expandedRows);
    }

    /**
     * Toggle a row's expansion state
     */
    public function toggleRowExpansion(int $rowId): void
    {
        if ($this->isRowExpanded($rowId)) {
            $this->collapseRow($rowId);
        } else {
            $this->expandRow($rowId);
        }
    }

    /**
     * Expand a specific row
     */
    public function expandRow(int $rowId): void
    {
        if (!$this->isRowExpanded($rowId)) {
            $this->expandedRows[] = $rowId;
        }
    }

    /**
     * Collapse a specific row and all its descendants
     */
    public function collapseRow(int $rowId): void
    {
        // Remove the row itself
        $this->expandedRows = array_values(
            array_filter($this->expandedRows, fn ($id) => $id !== $rowId)
        );

        // Get all descendants of this row and collapse them too
        $descendants = $this->getDescendantIds($rowId);
        $this->expandedRows = array_values(
            array_filter($this->expandedRows, fn ($id) => !in_array($id, $descendants))
        );
    }

    /**
     * Expand all rows (future implementation)
     */
    public function expandAll(): void
    {
        // Get all records that have children
        $model = $this->getRelationship()->getModel();

        if (method_exists($model, 'hasChildren')) {
            $parentIds = $this->getRelationship()
                ->whereHas('children')
                ->pluck('id')
                ->toArray();

            $this->expandedRows = array_unique(array_merge($this->expandedRows, $parentIds));
        }
    }

    /**
     * Collapse all rows (future implementation)
     */
    public function collapseAll(): void
    {
        $this->expandedRows = [];
    }

    /**
     * Get descendant IDs for a given parent ID
     */
    protected function getDescendantIds(int $parentId): array
    {
        $model = $this->getRelationship()->getModel();
        $record = $model::find($parentId);

        if ($record && method_exists($record, 'getAllDescendantIds')) {
            return $record->getAllDescendantIds();
        }

        return [];
    }

    /**
     * Apply nested table query modifications
     */
    protected function applyNestedTableQuery(Builder $query): Builder
    {
        // Start with root items
        $query->where(function ($q) {
            $q->whereNull('parent_id');

            // Add children of expanded rows
            if (!empty($this->expandedRows)) {
                $q->orWhereIn('parent_id', $this->expandedRows);
            }
        });

        // Just order by sort_order and id for now
        // We'll do the proper hierarchical sorting in getTableRecords()
        $query->orderBy('sort_order', 'ASC')
              ->orderBy('id', 'ASC');

        return $query;
    }

    /**
     * Override to apply hierarchical sorting after records are fetched
     */
    public function getTableRecords(): \Illuminate\Support\Collection | \Illuminate\Contracts\Pagination\Paginator | \Illuminate\Contracts\Pagination\CursorPaginator
    {
        // Check if pagination is enabled
        $query = $this->getFilteredTableQuery();

        // Eager load parent chain and children count
        $query->with([
            'parent.parent.parent.parent.parent', // Up to max depth
        ])->withCount('children');

        // For now, we'll disable pagination for nested tables to support hierarchical sorting
        // If pagination is needed in the future, we'll need to handle it differently
        $records = $query->get();

        // Apply hierarchical sorting
        return $this->sortRecordsHierarchically($records);
    }

    /**
     * Sort records hierarchically - children appear immediately after their parent
     */
    protected function sortRecordsHierarchically($records)
    {
        $sorted = collect();

        // Build a map of children by parent_id for quick lookup
        $childrenByParent = $records->groupBy('parent_id');

        // Start with root items (parent_id = null)
        $roots = $childrenByParent->get(null, collect())
                    ->sortBy('sort_order')
                    ->values();

        // Recursively add each root and its children
        foreach ($roots as $root) {
            $this->addRecordAndChildren($sorted, $root, $childrenByParent);
        }

        return $sorted;
    }

    /**
     * Recursively add a record and its children to the sorted collection
     */
    protected function addRecordAndChildren($sorted, $record, $childrenByParent)
    {
        // Add the current record
        $sorted->push($record);

        // If this record is expanded, add its children
        if ($this->isRowExpanded($record->id)) {
            $children = $childrenByParent->get($record->id, collect())
                            ->sortBy('sort_order')
                            ->values();

            foreach ($children as $child) {
                $this->addRecordAndChildren($sorted, $child, $childrenByParent);
            }
        }
    }

    /**
     * Apply nested table query with filters (preserve ancestor chain)
     */
    protected function applyNestedTableQueryWithFilters(Builder $query, array $matchingIds = []): Builder
    {
        if (empty($matchingIds)) {
            return $this->applyNestedTableQuery($query);
        }

        // Get all ancestor IDs for matching records
        $model = $this->getRelationship()->getModel();
        $ancestorIds = [];

        foreach ($matchingIds as $id) {
            $record = $model::find($id);
            if ($record && method_exists($record, 'getAncestorIds')) {
                $ancestorIds = array_merge($ancestorIds, $record->getAncestorIds());
            }
        }

        $allVisibleIds = array_unique(array_merge($matchingIds, $ancestorIds));

        // Show matching items + their ancestors + expanded children
        $query->where(function ($q) use ($allVisibleIds) {
            $q->whereIn('id', $allVisibleIds);

            // Also include children of expanded rows if they're in the visible set
            if (!empty($this->expandedRows)) {
                $q->orWhere(function ($subQ) use ($allVisibleIds) {
                    $subQ->whereIn('parent_id', $this->expandedRows)
                         ->whereIn('id', $allVisibleIds);
                });
            }
        });

        // Order by hierarchy
        $query->orderByRaw('COALESCE(parent_id, 0) ASC')
              ->orderBy('sort_order', 'ASC');

        return $query;
    }

    /**
     * Auto-expand parent when a new child is created
     */
    protected function autoExpandParent(?int $parentId): void
    {
        if ($parentId && !$this->isRowExpanded($parentId)) {
            $this->expandRow($parentId);
        }
    }
}
