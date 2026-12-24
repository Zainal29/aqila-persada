<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\SitePage;
use Illuminate\Http\Response;

class SitemapController
{
    public function __invoke(): Response
    {
        $urls = [
            ['loc' => route('home'), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => route('branches.index'), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => route('booking.create'), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => route('blog.index'), 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => route('faq.index'), 'changefreq' => 'weekly', 'priority' => '0.7'],
        ];

        $posts = Post::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        foreach ($posts as $post) {
            $lastmod = $post->updated_at ?? $post->published_at;
            $urls[] = [
                'loc' => route('blog.show', $post->slug),
                'lastmod' => $lastmod?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ];
        }

        $pages = SitePage::query()
            ->published()
            ->orderBy('title')
            ->orderBy('id')
            ->get();

        foreach ($pages as $page) {
            $urls[] = [
                'loc' => route('page.show', $page->slug),
                'lastmod' => $page->updated_at?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.6',
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $item) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.$this->escapeXml((string) $item['loc'])."</loc>\n";

            if (! empty($item['lastmod'])) {
                $xml .= '    <lastmod>'.$this->escapeXml((string) $item['lastmod'])."</lastmod>\n";
            }

            $xml .= '    <changefreq>'.$this->escapeXml((string) $item['changefreq'])."</changefreq>\n";
            $xml .= '    <priority>'.$this->escapeXml((string) $item['priority'])."</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>'."\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
