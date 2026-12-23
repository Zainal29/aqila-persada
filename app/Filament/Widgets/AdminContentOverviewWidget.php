<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\FaqTestimonials\FaqTestimonialResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\SitePages\SitePageResource;
use App\Models\Announcement;
use App\Models\FaqTestimonial;
use App\Models\Post;
use App\Models\SitePage;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminContentOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 20;

    protected ?string $heading = 'Ringkasan Konten Website';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_konten']);
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $publishedPosts = Post::query()->published()->count();
        $draftPosts = Post::query()->where('status', 'draft')->count();
        $publishedPages = SitePage::query()->published()->count();
        $publishedFaqTestimonials = FaqTestimonial::query()->published()->count();
        $activeAnnouncements = Announcement::query()->currentlyActive()->count();

        return [
            Stat::make('Artikel Tayang', $publishedPosts)
                ->description($draftPosts.' draf menunggu terbit')
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->color('success')
                ->url(PostResource::getUrl('index')),
            Stat::make('Halaman Aktif', $publishedPages)
                ->description('Halaman statis publik')
                ->descriptionIcon(Heroicon::OutlinedDocumentDuplicate)
                ->color('info')
                ->url(SitePageResource::getUrl('index')),
            Stat::make('FAQ & Testimoni Tayang', $publishedFaqTestimonials)
                ->description('Tampil di situs publik')
                ->descriptionIcon(Heroicon::OutlinedQuestionMarkCircle)
                ->color('info')
                ->url(FaqTestimonialResource::getUrl('index')),
            Stat::make('Pengumuman Aktif', $activeAnnouncements)
                ->description('Berjalan dalam periode tayang')
                ->descriptionIcon(Heroicon::OutlinedMegaphone)
                ->color($activeAnnouncements > 0 ? 'warning' : 'gray')
                ->url(AnnouncementResource::getUrl('index')),
        ];
    }
}
