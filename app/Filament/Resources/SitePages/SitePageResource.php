<?php

namespace App\Filament\Resources\SitePages;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\SitePages\Pages\CreateSitePage;
use App\Filament\Resources\SitePages\Pages\EditSitePage;
use App\Filament\Resources\SitePages\Pages\ListSitePages;
use App\Filament\Resources\SitePages\Schemas\SitePageForm;
use App\Filament\Resources\SitePages\Tables\SitePagesTable;
use App\Models\SitePage;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class SitePageResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = SitePage::class;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Website';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Halaman Situs';

    protected static ?string $modelLabel = 'Halaman Situs';

    protected static ?string $pluralModelLabel = 'Halaman Situs';

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return list<string>
     */
    protected static function viewRoles(): array
    {
        return ['pemilik', 'staf_konten'];
    }

    public static function canCreate(): bool
    {
        return self::canManageContent();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canManageContent();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManageContent();
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return SitePageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SitePagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSitePages::route('/'),
            'create' => CreateSitePage::route('/create'),
            'edit' => EditSitePage::route('/{record}/edit'),
        ];
    }

    private static function canManageContent(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_konten']);
    }
}
