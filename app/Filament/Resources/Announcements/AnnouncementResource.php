<?php

namespace App\Filament\Resources\Announcements;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Filament\Resources\Announcements\Schemas\AnnouncementForm;
use App\Filament\Resources\Announcements\Tables\AnnouncementsTable;
use App\Models\Announcement;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AnnouncementResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = Announcement::class;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Website';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 40;

    protected static ?string $navigationLabel = 'Pengumuman';

    protected static ?string $modelLabel = 'Pengumuman';

    protected static ?string $pluralModelLabel = 'Pengumuman';

    /**
     * @return list<string>
     */
    protected static function viewRoles(): array
    {
        return ['pemilik', 'staf_konten'];
    }

    public static function canCreate(): bool
    {
        return self::canManageContent();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canManageContent();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManageContent();
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return AnnouncementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AnnouncementsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnnouncements::route('/'),
            'create' => CreateAnnouncement::route('/create'),
            'edit' => EditAnnouncement::route('/{record}/edit'),
        ];
    }

    private static function canManageContent(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_konten']);
    }
}
