<?php

namespace App\Filament\Resources\MentorPayouts;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\MentorPayouts\Pages\ListMentorPayouts;
use App\Filament\Resources\MentorPayouts\Pages\ViewMentorPayout;
use App\Filament\Resources\MentorPayouts\Schemas\MentorPayoutInfolist;
use App\Filament\Resources\MentorPayouts\Tables\MentorPayoutsTable;
use App\Models\MentorPayout;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MentorPayoutResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = MentorPayout::class;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan & Laporan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Pencairan Mentor';

    protected static ?string $modelLabel = 'Pencairan Mentor';

    protected static ?string $pluralModelLabel = 'Pencairan Mentor';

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
        return MentorPayoutInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MentorPayoutsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMentorPayouts::route('/'),
            'view' => ViewMentorPayout::route('/{record}'),
        ];
    }
}
