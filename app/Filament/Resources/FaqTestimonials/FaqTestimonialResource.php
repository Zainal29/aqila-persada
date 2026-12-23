<?php

namespace App\Filament\Resources\FaqTestimonials;

use App\Filament\Concerns\HasPanelRoleAccess;
use App\Filament\Resources\FaqTestimonials\Pages\CreateFaqTestimonial;
use App\Filament\Resources\FaqTestimonials\Pages\EditFaqTestimonial;
use App\Filament\Resources\FaqTestimonials\Pages\ListFaqTestimonials;
use App\Filament\Resources\FaqTestimonials\Schemas\FaqTestimonialForm;
use App\Filament\Resources\FaqTestimonials\Tables\FaqTestimonialsTable;
use App\Models\FaqTestimonial;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class FaqTestimonialResource extends Resource
{
    use HasPanelRoleAccess;

    protected static ?string $model = FaqTestimonial::class;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Website';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?int $navigationSort = 30;

    protected static ?string $navigationLabel = 'FAQ & Testimoni';

    protected static ?string $modelLabel = 'FAQ / Testimoni';

    protected static ?string $pluralModelLabel = 'FAQ & Testimoni';

    protected static ?string $recordTitleAttribute = 'title_or_author';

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
        return FaqTestimonialForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FaqTestimonialsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFaqTestimonials::route('/'),
            'create' => CreateFaqTestimonial::route('/create'),
            'edit' => EditFaqTestimonial::route('/{record}/edit'),
        ];
    }

    private static function canManageContent(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_konten']);
    }
}
