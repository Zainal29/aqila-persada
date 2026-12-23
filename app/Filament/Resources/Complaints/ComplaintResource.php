<?php

namespace App\Filament\Resources\Complaints;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\Complaints\Pages\ListComplaints;
use App\Filament\Resources\Complaints\Pages\ViewComplaint;
use App\Filament\Resources\Complaints\Schemas\ComplaintInfolist;
use App\Filament\Resources\Complaints\Tables\ComplaintsTable;
use App\Models\Complaint;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ComplaintResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = Complaint::class;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional Harian';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Keluhan & Ganti Mentor';

    protected static ?string $modelLabel = 'Keluhan';

    protected static ?string $pluralModelLabel = 'Keluhan & Ganti Mentor';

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
        return ComplaintInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ComplaintsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComplaints::route('/'),
            'view' => ViewComplaint::route('/{record}'),
        ];
    }
}
