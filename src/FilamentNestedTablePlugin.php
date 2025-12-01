<?php

namespace SivarajD\FilamentNestedTable;

use Filament\Contracts\Plugin;
use Filament\Panel;

class FilamentNestedTablePlugin implements Plugin
{
    public function getId(): string
    {
        return 'filament-nested-table';
    }

    public function register(Panel $panel): void
    {
        //
    }

    public function boot(Panel $panel): void
    {
        // Plugin provides HasNestedTableState trait for hierarchical table functionality
        // No additional assets needed - uses native Filament/Livewire features
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        return filament(app(static::class)->getId());
    }
}
