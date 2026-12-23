<?php

namespace App\Filament\Resources\StudentReports;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\StudentReports\Pages\ListStudentReports;
use App\Filament\Resources\StudentReports\Pages\ViewStudentReport;
use App\Filament\Resources\StudentReports\Schemas\StudentReportInfolist;
use App\Filament\Resources\StudentReports\Tables\StudentReportsTable;
use App\Models\StudentReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class StudentReportResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = StudentReport::class;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional Harian';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?int $navigationSort = 30;

    protected static ?string $navigationLabel = 'Rapor QR Siswa';

    protected static ?string $modelLabel = 'Rapor QR Siswa';

    protected static ?string $pluralModelLabel = 'Rapor QR Siswa';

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
        return StudentReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StudentReportsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentReports::route('/'),
            'view' => ViewStudentReport::route('/{record}'),
        ];
    }
}
