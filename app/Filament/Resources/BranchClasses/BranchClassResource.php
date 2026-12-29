<?php

namespace App\Filament\Resources\BranchClasses;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\BranchClasses\Pages\CreateBranchClass;
use App\Filament\Resources\BranchClasses\Pages\EditBranchClass;
use App\Filament\Resources\BranchClasses\Pages\ListBranchClasses;
use App\Filament\Resources\BranchClasses\Pages\ViewBranchClass;
use App\Filament\Resources\BranchClasses\Schemas\BranchClassForm;
use App\Filament\Resources\BranchClasses\Schemas\BranchClassInfolist;
use App\Filament\Resources\BranchClasses\Tables\BranchClassesTable;
use App\Models\BranchClass;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class BranchClassResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = BranchClass::class;

    protected static string|UnitEnum|null $navigationGroup = 'Pengguna, Mentor & Cabang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 30;

    protected static ?string $navigationLabel = 'Verifikasi Kelas Cabang';

    protected static ?string $modelLabel = 'Kelas Cabang';

    protected static ?string $pluralModelLabel = 'Verifikasi Kelas Cabang';

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return list<string>
     */
    protected static function viewRoles(): array
    {
        return ['pemilik', 'staf_jaga'];
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return BranchClassForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BranchClassInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BranchClassesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBranchClasses::route('/'),
            'create' => CreateBranchClass::route('/create'),
            'view' => ViewBranchClass::route('/{record}'),
            'edit' => EditBranchClass::route('/{record}/edit'),
        ];
    }
}
