<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\Schemas\PostForm;
use App\Filament\Resources\Posts\Tables\PostsTable;
use App\Models\Post;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PostResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = Post::class;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Website';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Artikel & Berita';

    protected static ?string $modelLabel = 'Artikel';

    protected static ?string $pluralModelLabel = 'Artikel & Berita';

    protected static ?string $recordTitleAttribute = 'title';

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
        return PostForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PostsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }

    private static function canManageContent(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_konten']);
    }
}
