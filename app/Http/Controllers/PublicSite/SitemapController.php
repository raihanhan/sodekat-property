<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Response;

/**
 * XML sitemap with the static public pages and every publicly visible listing.
 * Drafts, archived, scheduled, and deleted listings never appear.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $entries = array_map(
            fn (string $route): array => ['loc' => route($route), 'lastmod' => null],
            ['home', 'properties.index', 'about', 'contact', 'faq', 'privacy'],
        );

        foreach (Property::query()->publiclyVisible()->orderBy('id')->select(['id', 'slug', 'updated_at'])->lazyById(500) as $property) {
            $entries[] = ['loc' => $property->publicUrl(), 'lastmod' => $property->updated_at?->toAtomString()];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($entries as $entry) {
            $xml .= '  <url><loc>'.htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>';
            $xml .= $entry['lastmod'] !== null ? '<lastmod>'.$entry['lastmod'].'</lastmod>' : '';
            $xml .= "</url>\n";
        }

        $xml .= '</urlset>'."\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
