<?php

namespace App\Filament\Resources\Packages;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\Packages\Pages\CreatePackage;
use App\Filament\Resources\Packages\Pages\EditPackage;
use App\Filament\Resources\Packages\Pages\ListPackages;
use App\Filament\Resources\Packages\Schemas\PackageForm;
use App\Filament\Resources\Packages\Tables\PackagesTable;
use App\Models\Package;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PackageResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = Package::class;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan & Cek Sebelum Buka';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Paket Belajar';

    protected static ?string $modelLabel = 'Paket Belajar';

    protected static ?string $pluralModelLabel = 'Paket Belajar';

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return list<string>
     */
    protected static function viewRoles(): array
    {
        return ['pemilik', 'staf_jaga'];
    }

    public static function form(Schema $schema): Schema
    {
        return PackageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PackagesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPackages::route('/'),
            'create' => CreatePackage::route('/create'),
            'edit' => EditPackage::route('/{record}/edit'),
        ];
    }
}
