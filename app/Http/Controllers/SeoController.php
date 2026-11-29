<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SeoController extends Controller
{
    /**
     * Public pages worth indexing. Admin, lookup and form-submission screens
     * stay out of the sitemap on purpose.
     *
     * @var array<int, array{route: string, priority: string}>
     */
    private const PAGES = [
        ['route' => 'landing', 'priority' => '1.0'],
        ['route' => 'patron.home', 'priority' => '0.9'],
        ['route' => 'patron.mreserve', 'priority' => '0.8'],
        ['route' => 'patron.faq', 'priority' => '0.6'],
        ['route' => 'patron.guidelines', 'priority' => '0.6'],
        ['route' => 'patron.feedback', 'priority' => '0.5'],
        ['route' => 'patron.privacy', 'priority' => '0.3'],
    ];

    public function sitemap(): Response
    {
        $lastModified = now()->toAtomString();
        $items = '';

        foreach (self::PAGES as $page) {
            $items .= sprintf(
                "    <url>\n        <loc>%s</loc>\n        <lastmod>%s</lastmod>\n        <changefreq>weekly</changefreq>\n        <priority>%s</priority>\n    </url>\n",
                htmlspecialchars(route($page['route']), ENT_XML1 | ENT_QUOTES, 'UTF-8'),
                $lastModified,
                $page['priority']
            );
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
            . $items
            . '</urlset>' . "\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * Served from Laravel (not public/robots.txt) so the Sitemap line always
     * points at the host the application is actually deployed on.
     */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            '',
            'Sitemap: ' . route('seo.sitemap'),
        ];

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
