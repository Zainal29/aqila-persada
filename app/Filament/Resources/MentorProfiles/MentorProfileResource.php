<?php

namespace App\Filament\Resources\MentorProfiles;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\MentorProfiles\Pages\EditMentorProfile;
use App\Filament\Resources\MentorProfiles\Pages\ListMentorProfiles;
use App\Filament\Resources\MentorProfiles\Pages\ViewMentorProfile;
use App\Filament\Resources\MentorProfiles\Schemas\MentorProfileForm;
use App\Filament\Resources\MentorProfiles\Schemas\MentorProfileInfolist;
use App\Filament\Resources\MentorProfiles\Tables\MentorProfilesTable;
use App\Models\MentorProfile;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MentorProfileResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = MentorProfile::class;

    protected static string|UnitEnum|null $navigationGroup = 'Pengguna, Mentor & Cabang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Verifikasi Mentor';

    protected static ?string $modelLabel = 'Profil Mentor';

    protected static ?string $pluralModelLabel = 'Verifikasi Mentor';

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
        return MentorProfileForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MentorProfileInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MentorProfilesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMentorProfiles::route('/'),
            'view' => ViewMentorProfile::route('/{record}'),
            'edit' => EditMentorProfile::route('/{record}/edit'),
        ];
    }
}
