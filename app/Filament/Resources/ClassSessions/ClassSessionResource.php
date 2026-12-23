<?php

namespace App\Filament\Resources\ClassSessions;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\ClassSessions\Pages\ListClassSessions;
use App\Filament\Resources\ClassSessions\Pages\ViewClassSession;
use App\Filament\Resources\ClassSessions\Schemas\ClassSessionInfolist;
use App\Filament\Resources\ClassSessions\Tables\ClassSessionsTable;
use App\Models\ClassSession;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ClassSessionResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = ClassSession::class;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional Harian';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Jadwal & Sesi Kelas';

    protected static ?string $modelLabel = 'Sesi Kelas';

    protected static ?string $pluralModelLabel = 'Jadwal & Sesi Kelas';

    /**
     * @return list<string>
     */
    protected static function viewRoles(): array
    {
        return ['pemilik', 'staf_jaga'];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return ClassSessionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClassSessionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClassSessions::route('/'),
            'view' => ViewClassSession::route('/{record}'),
        ];
    }
}
