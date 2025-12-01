# Filament Nested Table

[![Latest Version on Packagist](https://img.shields.io/packagist/v/sivarajd/filament-nested-table.svg?style=flat-square)](https://packagist.org/packages/sivarajd/filament-nested-table)
[![Total Downloads](https://img.shields.io/packagist/dt/sivarajd/filament-nested-table.svg?style=flat-square)](https://packagist.org/packages/sivarajd/filament-nested-table)

A Filament plugin that provides expandable/collapsible hierarchical table functionality with drag-and-drop sorting support. Use this to easily manage your hierarchical categories, organization structure, project WBS, etc.

## Features

- ✅ Simple `NestedTableColumn` component - no complex configuration needed
- ✅ Expandable/collapsible rows with configurable icons
- ✅ Visual hierarchy indication with configurable prefix characters
- ✅ Maximum depth limit (default: 5 levels, configurable via config)
- ✅ Drag-and-drop reordering within same parent
- ✅ Auto-expand parent when creating child items
- ✅ Automatic sort_order assignment for new items
- ✅ Recursive hierarchical sorting (works for unlimited depth)
- ✅ Livewire state management for expand/collapse
- ✅ No additional assets needed - uses native Filament/Livewire features
- 🔮 Expand All / Collapse All actions (future)

## Requirements

- PHP 8.2+
- Laravel 11.0+ or 12.0+
- Filament 4.0+

## Installation

You can install the package via composer:

```bash
composer require sivarajd/filament-nested-table
```

Optionally, you can publish the config file with:

```bash
php artisan vendor:publish --tag="filament-nested-table-config"
```

This is the contents of the published config file. 
Note that we need to use em-space or en-space instead of normal space for this to work.

```php
return [
    // Maximum nesting depth
    'max_depth' => env('FILAMENT_NESTED_TABLE_MAX_DEPTH', 5),

    // Icons for expand/collapse states
    'icons' => [
        'expanded' => '⯆',      // Icon shown when row is expanded
        'collapsed' => '⯈',     // Icon shown when row is collapsed
        'no_children' => ' ',   // Icon/character for items with no children (one em-space)
    ],

    // Character(s) used for visual indentation
    'hierarchy_prefix' => '  ',  // Two spaces per level (two em-spaces)
];
```

## Register the Plugin

Add the plugin to your Filament panel in `app/Providers/Filament/AdminPanelProvider.php`:

```php
use SivarajD\FilamentNestedTable\FilamentNestedTablePlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugins([
            FilamentNestedTablePlugin::make(),
        ]);
}
```

## Usage

### 1. Prepare Your Model

Add the `HasHierarchy` trait to your model:

```php
use SivarajD\FilamentNestedTable\Concerns\HasHierarchy;

class Task extends Model
{
    use HasHierarchy;

    // Your model must have:
    // - parent_id column (nullable foreign key to self)
    // - sort_order column (integer)
}
```

The `HasHierarchy` trait provides:
- `parent()` - BelongsTo relationship to parent
- `children()` - HasMany relationship to children
- `scopeRoots($query)` - Filter to top-level items
- `hasChildren()` - Check if item has children
- `getLevel()` - Get depth in hierarchy (0 = root)
- `getAllDescendantIds()` - Get all descendant IDs
- `getAncestorIds()` - Get all ancestor IDs
- `canHaveChildren()` - Check if item can have children (respects max depth)
- `getMaxDepth()` - Get configured maximum depth from config

### 2. Update Your Resource/RelationManager

Add the `HasNestedTableState` trait and use `NestedTableColumn`:

```php
use SivarajD\FilamentNestedTable\Concerns\HasNestedTableState;
use SivarajD\FilamentNestedTable\Columns\NestedTableColumn;

class TasksRelationManager extends RelationManager
{
    use HasNestedTableState;

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $this->applyNestedTableQuery($query))
            ->columns([
                // Simple! Just use NestedTableColumn instead of TextColumn
                NestedTableColumn::make('name')
                    ->label('Task Name')
                    ->searchable(),

                // Other columns...
            ])
            ->reorderable('sort_order')
            ->recordAction(null) // Disable default click-to-edit behavior
            ->headerActions([
                Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data) {
                        // Auto-assign sort_order if not set
                        if (!isset($data['sort_order']) || $data['sort_order'] === 0) {
                            $maxSortOrder = YourModel::where('parent_id', $data['parent_id'] ?? null)
                                ->max('sort_order') ?? -1;
                            $data['sort_order'] = $maxSortOrder + 1;
                        }
                        return $data;
                    })
                    ->after(function ($record) {
                        // Auto-expand parent when child is created
                        if ($record->parent_id) {
                            $this->autoExpandParent($record->parent_id);
                        }
                    }),
            ]);
    }
}
```

That's it! The `NestedTableColumn` handles all the complexity:
- ✅ Automatic indentation based on hierarchy level
- ✅ Expand/collapse icons with click handling
- ✅ Proper styling and hover effects
- ✅ Text wrapping
- ✅ Config-based customization

### 3. Customization Options

#### Override Icons Per Column

You can override the default icons for specific columns:

```php
NestedTableColumn::make('name')
    ->label('Task Name')
    ->expandedIcon('⊟')
    ->collapsedIcon('⊞')
    ->noChildrenIcon('•')
```

#### Override Hierarchy Prefix Per Column

```php
NestedTableColumn::make('name')
    ->label('Task Name')
    ->hierarchyPrefix('→ ')  // Use arrow instead of spaces
    // or
    ->hierarchyPrefix('—')   // Use em-dashes
```

## Database Schema Requirements

Your table must have these columns:

```php
Schema::create('tasks', function (Blueprint $table) {
    $table->id();
    $table->foreignId('parent_id')->nullable()->constrained('tasks')->cascadeOnDelete();
    $table->integer('sort_order')->default(0);
    $table->string('name');
    // ... other columns
    $table->timestamps();

    $table->index('parent_id');
    $table->index('sort_order');
});
```

## How It Works

### Query Modification

The plugin modifies the table query to show:
1. All root-level items (parent_id IS NULL)
2. Children of expanded items (parent_id IN expandedRows)
3. When filters are active: matching items + their ancestor chain

### State Management

Expanded row IDs are stored in the Livewire component's `$expandedRows` property:
- Persists during the session
- Cleared when filters/search are changed
- Not persisted across page refreshes (by design)

### Hierarchical Sorting

The `getTableRecords()` method implements PHP-based recursive sorting that:
- Maintains parent-child relationships
- Respects the sort_order within each level
- Works correctly for unlimited depth (up to configured max)
- Doesn't rely on SQL window functions

### Drag-and-Drop Sorting

The `reorderable('sort_order')` feature allows:
- Reordering items within the same parent
- Cannot drag items to different parent levels (use Edit form to change parent)
- Moving a parent automatically moves all its children

## Troubleshooting

### Icons not showing
- Make sure the plugin is registered in your PanelProvider
- Check browser console for asset loading errors

### Expand/collapse not working
- Verify your model uses `HasHierarchy` trait
- Ensure your Resource / RelationManager uses `HasNestedTableState` trait
- Check that `modifyQueryUsing` is applied to the table
- **IMPORTANT**: Add `->recordAction(null)` to disable default row click behavior

### Sorting not working
- Ensure `sort_order` column exists in database
- Check that `->reorderable('sort_order')` is set
- Verify records have valid sort_order values

### Maximum depth exceeded
- Default is 5 levels
- Change via `config/filament-nested-table.php`
- Items at max depth will have `canHaveChildren()` return false

## Future Improvements

The following features and enhancements are being considered for future releases. Pull requests are welcome.

### Performance Optimizations
- **Pagination Support**: Add hierarchical pagination that respects parent-child relationships
- **Lazy Loading**: Load children on-demand instead of eagerly loading entire tree
- **Virtual Scrolling**: For very large datasets (1000+ items), render only visible rows

### User Experience
- **Hover Cursor**: Change cursor when hovering on NestedTableColumn to clickable
- **Loading Icon**: Show loading icon when the NestedTableColumn is clicked
- **Expand All / Collapse All Actions**: Add header actions to expand or collapse entire tree
- **Remember Expanded State**: Option to persist expanded rows in session or database
- **Keyboard Navigation**: Arrow keys for navigation, Space/Enter for expand/collapse
- **Bulk Operations**: Support selecting children when parent is selected

### Functionality
- **Cross-Parent Drag-and-Drop**: Allow dragging items to different parent levels with visual feedback
- **Custom Expand/Collapse Animations**: Smooth transitions when expanding/collapsing rows
- **Search Highlighting**: Auto-expand and highlight matching items when searching
- **Export/Import**: Preserve hierarchy when exporting to CSV/Excel

### Developer Experience
- **Event Hooks**: Callbacks for expand/collapse/reorder events
- **Testing Helpers**: PHPUnit helpers for testing hierarchical data

### Advanced Features
- **Materialized Path**: Alternative hierarchy implementation for better query performance
- **Tree Validation**: Automatic detection and prevention of circular references
- **Soft Delete Support**: Handle deleted parents/children gracefully

## Contributing

Contributions are welcome! If you'd like to implement any of the future improvements above or have other ideas, please:

1. Open an issue to discuss the feature
2. Fork the repository
3. Create a feature branch
4. Submit a pull request

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
