<?php

namespace App\Filament\Resources\AffiliateCommissions;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\AffiliateCommissions\Pages\ListAffiliateCommissions;
use App\Filament\Resources\AffiliateCommissions\Pages\ViewAffiliateCommission;
use App\Filament\Resources\AffiliateCommissions\Schemas\AffiliateCommissionInfolist;
use App\Filament\Resources\AffiliateCommissions\Tables\AffiliateCommissionsTable;
use App\Models\AffiliateCommission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AffiliateCommissionResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = AffiliateCommission::class;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan & Laporan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Komisi Afiliator';

    protected static ?string $modelLabel = 'Komisi Afiliator';

    protected static ?string $pluralModelLabel = 'Komisi Afiliator';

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
        return AffiliateCommissionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AffiliateCommissionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAffiliateCommissions::route('/'),
            'view' => ViewAffiliateCommission::route('/{record}'),
        ];
    }
}
