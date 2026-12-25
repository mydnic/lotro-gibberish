<?php

namespace App\Http\Controllers;

use App\Models\Configuration;
use App\Models\User;
use Illuminate\Support\Facades\Response;

class SitemapController extends Controller
{
    public function index()
    {
        $urls = collect([
            [
                'loc' => route('home'),
                'changefreq' => 'daily',
                'priority' => '1.0',
            ],
            [
                'loc' => route('creators.index'),
                'changefreq' => 'daily',
                'priority' => '0.8',
            ],
        ]);

        $configurations = Configuration::public()->select('uuid', 'updated_at')->get();

        foreach ($configurations as $configuration) {
            $urls->push([
                'loc' => route('configuration.show', $configuration),
                'lastmod' => $configuration->updated_at->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.6',
            ]);
        }

        $creators = User::whereHas('configurations', function ($query) {
            $query->where('is_public', true);
        })->select('id', 'username')->get();

        foreach ($creators as $creator) {
            $urls->push([
                'loc' => route('creators.show', $creator->username),
                'changefreq' => 'weekly',
                'priority' => '0.5',
            ]);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $xml .= '<url>'."\n";
            $xml .= '<loc>'.e($url['loc']).'</loc>'."\n";

            if (isset($url['lastmod'])) {
                $xml .= '<lastmod>'.e($url['lastmod']).'</lastmod>'."\n";
            }

            $xml .= '<changefreq>'.e($url['changefreq']).'</changefreq>'."\n";
            $xml .= '<priority>'.e($url['priority']).'</priority>'."\n";
            $xml .= '</url>'."\n";
        }

        $xml .= '</urlset>';

        return Response::make($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
