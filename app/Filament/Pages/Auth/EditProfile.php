<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class EditProfile extends BaseEditProfile
{
    public function form(Schema $schema): Schema
    {
        $avatarUpload = FileUpload::make('avatar_path')
            ->label('Foto Profil')
            ->avatar()
            ->image()
            ->disk('public')
            ->directory('avatars')
            ->visibility('public')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(2048)
            ->helperText('Format JPG, PNG, atau WEBP. Maksimal 2 MB.');

        if (method_exists($avatarUpload, 'preventFilePathTampering')) {
            $avatarUpload->preventFilePathTampering();
        }

        $components = [
            $avatarUpload,
            $this->getNameFormComponent(),
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
        ];

        if (method_exists($this, 'getCurrentPasswordFormComponent')) {
            $components[] = $this->getCurrentPasswordFormComponent();
        }

        return $schema->components($components);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $oldAvatarPath = $record->getAttribute('avatar_path');
        $record = parent::handleRecordUpdate($record, $data);
        $newAvatarPath = $record->getAttribute('avatar_path');

        if (filled($oldAvatarPath) && $oldAvatarPath !== $newAvatarPath) {
            Storage::disk('public')->delete($oldAvatarPath);
        }

        return $record;
    }
}