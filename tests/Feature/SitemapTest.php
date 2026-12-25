<?php

namespace Tests\Feature;

use App\Models\Configuration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_is_accessible()
    {
        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function test_sitemap_contains_valid_xml_with_public_configuration_urls()
    {
        $configuration = Configuration::factory()->create(['is_public' => true]);

        Configuration::factory()->create(['is_public' => false]);

        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);

        $content = $response->getContent();

        $this->assertStringStartsWith('<?xml', $content);

        $xml = simplexml_load_string($content);

        $this->assertNotFalse($xml, 'Sitemap response is not valid XML.');

        $locations = array_map('strval', $xml->xpath('//url/loc'));

        $this->assertContains(route('home'), $locations);
        $this->assertContains(route('configuration.show', $configuration), $locations);
    }
}
