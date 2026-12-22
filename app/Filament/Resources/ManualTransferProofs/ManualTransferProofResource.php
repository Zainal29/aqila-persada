<?php

namespace App\Filament\Resources\ManualTransferProofs;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\ManualTransferProofs\Pages\ListManualTransferProofs;
use App\Filament\Resources\ManualTransferProofs\Pages\ViewManualTransferProof;
use App\Filament\Resources\ManualTransferProofs\Schemas\ManualTransferProofInfolist;
use App\Filament\Resources\ManualTransferProofs\Tables\ManualTransferProofsTable;
use App\Models\ManualTransferProof;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ManualTransferProofResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = ManualTransferProof::class;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan & Laporan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Verifikasi Transfer Manual';

    protected static ?string $modelLabel = 'Bukti Transfer Manual';

    protected static ?string $pluralModelLabel = 'Verifikasi Transfer Manual';

    /**
     * @return list<string>
     */
    protected static function viewRoles(): array
    {
        return ['pemilik', 'staf_jaga'];
    }

    /**
     * @return list<string>
     */
    protected static function manageRoles(): array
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
        return ManualTransferProofInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ManualTransferProofsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListManualTransferProofs::route('/'),
            'view' => ViewManualTransferProof::route('/{record}'),
        ];
    }
}
