<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_has_seo_metadata_and_favicon_assets(): void
    {
        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('<meta name="description"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('rel="icon"', false);

        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
        $this->assertFileExists(public_path('favicon.svg'));
        $this->assertFileExists(public_path('images/og-lokapantau.png'));
    }

    public function test_security_headers_are_sent_on_responses(): void
    {
        $this->get(route('landing'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
    }

    public function test_impact_page_is_accessible_and_linked_from_navigation(): void
    {
        $this->get(route('landing'))
            ->assertOk()
            ->assertSee(route('dampak'), false);

        $this->get(route('dampak'))
            ->assertOk()
            ->assertSee('Dampak')
            ->assertSee('Pilot Semarang')
            ->assertSee('SDG 16');
    }

    public function test_registration_offers_location_fallback_when_gps_is_unavailable(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Gunakan Lokasi Default');
    }

    public function test_registration_alpine_state_attribute_is_not_broken_by_quotes(): void
    {
        $html = $this->get(route('register'))->assertOk()->getContent();

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument;
        $dom->loadHTML($html, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);

        $node = null;
        foreach ($xpath->query('//*[@x-data]') as $candidate) {
            if (str_contains($candidate->getAttribute('x-data'), 'locate()')) {
                $node = $candidate;
                break;
            }
        }

        $this->assertNotNull($node, 'Elemen dengan state Alpine locate() tidak ditemukan.');
        $xData = $node->getAttribute('x-data');
        $this->assertStringContainsString('useDefaultLocation()', $xData);
        $this->assertStringContainsString("'-6.9932000'", $xData);
        $this->assertStringContainsString('Gunakan Lokasi Default', $xData);
    }

    public function test_unknown_url_renders_branded_not_found_page(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Kembali ke Beranda');
    }
}
