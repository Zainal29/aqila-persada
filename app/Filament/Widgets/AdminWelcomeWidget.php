<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\LaunchChecklist;
use App\Filament\Resources\ManualTransferProofs\ManualTransferProofResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Settings\SettingResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class AdminWelcomeWidget extends Widget
{
    protected string $view = 'filament.widgets.admin-welcome-widget';

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Filament::auth()->user();
        $now = now()->timezone('Asia/Jakarta');
        $hour = $now->hour;

        $greeting = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $roleLabels = [];
        $adminLinks = [];

        if ($user instanceof User) {
            if ($user->hasRole('pemilik')) {
                $roleLabels[] = 'Pemilik';
            }
            if ($user->hasRole('staf_jaga')) {
                $roleLabels[] = 'Staf Jaga';
            }
            if ($user->hasRole('staf_konten')) {
                $roleLabels[] = 'Staf Konten';
            }

            if ($user->hasAnyRole(['pemilik', 'staf_jaga'])) {
                $adminLinks[] = [
                    'label' => 'Pesanan',
                    'url' => OrderResource::getUrl('index'),
                ];
                $adminLinks[] = [
                    'label' => 'Verifikasi Transfer',
                    'url' => ManualTransferProofResource::getUrl('index'),
                ];
            }

            if ($user->hasAnyRole(['pemilik', 'staf_konten'])) {
                $adminLinks[] = [
                    'label' => 'Artikel & Berita',
                    'url' => PostResource::getUrl('index'),
                ];
            }

            if ($user->hasRole('pemilik')) {
                $adminLinks[] = [
                    'label' => 'Pengaturan',
                    'url' => SettingResource::getUrl('index'),
                ];
                $adminLinks[] = [
                    'label' => 'Cek Sebelum Buka',
                    'url' => LaunchChecklist::getUrl(),
                ];
            }
        }

        $localizedNow = $now->locale('id');
        $dateLabel = is_string($localizedNow)
            ? $now->translatedFormat('l, d F Y')
            : $localizedNow->translatedFormat('l, d F Y');

        return [
            'greeting' => $greeting,
            'userName' => $user instanceof User ? $user->name : 'Admin',
            'roleText' => $roleLabels !== [] ? implode(' · ', $roleLabels) : 'Admin',
            'dateLabel' => $dateLabel,
            'publicLinks' => [
                ['label' => 'Beranda', 'url' => route('home'), 'primary' => true],
                ['label' => 'Pesan Kelas', 'url' => route('booking.create'), 'primary' => false],
                ['label' => 'Cabang', 'url' => route('branches.index'), 'primary' => false],
                ['label' => 'Blog', 'url' => route('blog.index'), 'primary' => false],
                ['label' => 'FAQ', 'url' => route('faq.index'), 'primary' => false],
            ],
            'adminLinks' => $adminLinks,
        ];
    }
}
