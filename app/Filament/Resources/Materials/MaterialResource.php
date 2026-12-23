<?php

namespace App\Filament\Resources\Materials;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\Materials\Pages\CreateMaterial;
use App\Filament\Resources\Materials\Pages\EditMaterial;
use App\Filament\Resources\Materials\Pages\ListMaterials;
use App\Filament\Resources\Materials\Pages\ViewMaterial;
use App\Filament\Resources\Materials\Schemas\MaterialForm;
use App\Filament\Resources\Materials\Schemas\MaterialInfolist;
use App\Filament\Resources\Materials\Tables\MaterialsTable;
use App\Models\Material;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MaterialResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = Material::class;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional Harian';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Materi Belajar';

    protected static ?string $modelLabel = 'Materi Belajar';

    protected static ?string $pluralModelLabel = 'Materi Belajar';

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return list<string>
     */
    protected static function viewRoles(): array
    {
        return ['pemilik', 'staf_jaga'];
    }

    public static function canCreate(): bool
    {
        return self::isOwner();
    }

    public static function canEdit(Model $record): bool
    {
        return self::isOwner();
    }

    public static function canDelete(Model $record): bool
    {
        return self::isOwner();
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return MaterialForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MaterialInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MaterialsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMaterials::route('/'),
            'create' => CreateMaterial::route('/create'),
            'view' => ViewMaterial::route('/{record}'),
            'edit' => EditMaterial::route('/{record}/edit'),
        ];
    }

    private static function isOwner(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
    }
}
