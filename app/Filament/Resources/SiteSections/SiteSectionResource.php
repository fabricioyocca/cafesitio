<?php

namespace App\Filament\Resources\SiteSections;

use App\Filament\Resources\SiteSections\Pages\EditSiteSection;
use App\Filament\Resources\SiteSections\Pages\ListSiteSections;
use App\Filament\Resources\SiteSections\Schemas\SiteSectionForm;
use App\Filament\Resources\SiteSections\Tables\SiteSectionsTable;
use App\Models\SiteSection;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * The site's sections are fixed by the design, so they can be edited but not created or deleted.
 */
class SiteSectionResource extends Resource
{
    protected static ?string $model = SiteSection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWindow;

    protected static string|UnitEnum|null $navigationGroup = 'Contenido';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'sección';

    protected static ?string $pluralModelLabel = 'secciones del sitio';

    protected static ?string $navigationLabel = 'Secciones del sitio';

    protected static ?string $slug = 'secciones';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return SiteSectionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SiteSectionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSiteSections::route('/'),
            'edit' => EditSiteSection::route('/{record}/edit'),
        ];
    }
}
