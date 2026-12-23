<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\FaqTestimonial;
use App\Models\Post;
use App\Models\SitePage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PublicContentService
{
    /**
     * @return LengthAwarePaginator<int, Post>
     */
    public function publishedPosts(int $perPage = 9, ?string $category = null): LengthAwarePaginator
    {
        $safePerPage = max(1, min($perPage, 50));
        $cleanCategory = is_string($category) ? trim($category) : '';

        $query = Post::query()
            ->with('author')
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($cleanCategory !== '') {
            $query->where('category', $cleanCategory);
        }

        return $query->paginate($safePerPage)->withQueryString();
    }

    /**
     * @return Collection<int, Post>
     */
    public function latestPublishedPosts(int $limit = 3): Collection
    {
        $safeLimit = max(1, min($limit, 24));

        return Post::query()
            ->with('author')
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($safeLimit)
            ->get();
    }

    /**
     * @return list<string>
     */
    public function publishedCategories(): array
    {
        $rows = Post::query()
            ->published()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $categories = [];

        foreach ($rows as $category) {
            if (is_string($category) && trim($category) !== '') {
                $categories[] = $category;
            }
        }

        return $categories;
    }

    public function findPublishedPostBySlug(string $slug): ?Post
    {
        $cleanSlug = trim($slug);

        if ($cleanSlug === '') {
            return null;
        }

        return Post::query()
            ->with('author')
            ->published()
            ->where('slug', $cleanSlug)
            ->first();
    }

    public function findPublishedPageBySlug(string $slug): ?SitePage
    {
        $cleanSlug = trim($slug);

        if ($cleanSlug === '') {
            return null;
        }

        return SitePage::query()
            ->published()
            ->where('slug', $cleanSlug)
            ->first();
    }

    /**
     * @return Collection<int, FaqTestimonial>
     */
    public function publishedFaqs(int $limit = 20): Collection
    {
        $safeLimit = max(1, min($limit, 100));

        return FaqTestimonial::query()
            ->published()
            ->ofType('faq')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit($safeLimit)
            ->get();
    }

    /**
     * @return Collection<int, FaqTestimonial>
     */
    public function publishedTestimonials(int $limit = 12): Collection
    {
        $safeLimit = max(1, min($limit, 100));

        return FaqTestimonial::query()
            ->published()
            ->ofType('testimonial')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit($safeLimit)
            ->get();
    }

    /**
     * @return Collection<int, Announcement>
     */
    public function activeAnnouncements(int $limit = 3): Collection
    {
        $safeLimit = max(1, min($limit, 10));

        return Announcement::query()
            ->currentlyActive()
            ->orderByDesc('id')
            ->limit($safeLimit)
            ->get();
    }
}
