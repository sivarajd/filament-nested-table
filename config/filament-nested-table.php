<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Maximum Depth
    |--------------------------------------------------------------------------
    |
    | This value determines the default maximum nesting depth for hierarchical
    | models. You can override this in individual models by implementing the
    | getMaxDepth() method.
    |
    */
    'max_depth' => env('FILAMENT_NESTED_TABLE_MAX_DEPTH', 5),

    /*
    |--------------------------------------------------------------------------
    | Default Icons
    |--------------------------------------------------------------------------
    |
    | These are the default icons used for expand/collapse functionality.
    | You can override these per table column if needed.
    |
    */
    'icons' => [
        'expanded' => '⯆',
        'collapsed' => '⯈',
        'no_children' => ' ',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Hierarchy Prefix
    |--------------------------------------------------------------------------
    |
    | The character(s) used to indicate hierarchy levels in the name column.
    | Set to null to disable prefix.
    | NOTE: Using normal space doesn't work here. Use Em space ( ) instead.
    | Default is 2 em spaces.
    */
    'hierarchy_prefix' => '  ',
];
