<?php

namespace SivarajD\FilamentNestedTable\Columns;

use Filament\Tables\Columns\TextColumn;

class NestedTableColumn extends TextColumn
{
    protected string $iconExpanded;
    protected string $iconCollapsed;
    protected string $iconNoChildren;
    protected string $hierarchyPrefix;

    protected function setUp(): void
    {
        parent::setUp();

        // Load config values
        $this->iconExpanded = config('filament-nested-table.icons.expanded', '⯆');
        $this->iconCollapsed = config('filament-nested-table.icons.collapsed', '⯈');
        $this->iconNoChildren = config('filament-nested-table.icons.no_children', ' ');
        $this->hierarchyPrefix = config('filament-nested-table.hierarchy_prefix', '  ');

        // Disable default sorting as it conflicts with hierarchical ordering
        $this->sortable(false);

        // Apply the formatting logic
        $this->formatStateUsing(function ($state, $record, $livewire) {
            if (!$record) {
                return $state;
            }

            $level = $record->getLevel();
            $prefix = str_repeat($this->hierarchyPrefix, $level);

            if ($record->hasChildren()) {
                $prefix .= $livewire->isRowExpanded($record->id)
                    ? $this->iconExpanded
                    : $this->iconCollapsed;
            } else {
                $prefix .= $this->iconNoChildren;
            }

            return $prefix . ' ' . $state;
        });

        // Apply the click handling
        $this->extraAttributes(fn ($record, $livewire) => [
            'class' => $record && $record->hasChildren()
                ? 'cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-800 font-mono'
                : 'font-mono',
            'wire:click' => $record && $record->hasChildren()
                ? 'toggleRowExpansion(' . $record->id . ')'
                : '',
            'style' => 'user-select: none;',
        ]);

        // Enable text wrapping by default
        $this->wrap();
    }

    /**
     * Set custom icon for expanded state
     */
    public function expandedIcon(string $icon): static
    {
        $this->iconExpanded = $icon;
        return $this;
    }

    /**
     * Set custom icon for collapsed state
     */
    public function collapsedIcon(string $icon): static
    {
        $this->iconCollapsed = $icon;
        return $this;
    }

    /**
     * Set custom icon for items with no children
     */
    public function noChildrenIcon(string $icon): static
    {
        $this->iconNoChildren = $icon;
        return $this;
    }

    /**
     * Set custom hierarchy prefix (indentation character)
     */
    public function hierarchyPrefix(string $prefix): static
    {
        $this->hierarchyPrefix = $prefix;
        return $this;
    }
}
