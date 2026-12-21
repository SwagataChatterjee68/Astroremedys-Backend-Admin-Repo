<?php

namespace Tests\Unit;

use App\Services\JyotishamApiService;
use Tests\TestCase;

class JyotishamApiServiceTest extends TestCase
{
    public function test_normalizes_unavailable_planetary_boolean_to_null(): void
    {
        $result = JyotishamApiService::normalizePlanetDetails([
            'response' => [
                ['is_combust' => '-'],
            ],
        ]);

        $this->assertNull($result['response'][0]['is_combust']);
    }

    public function test_preserves_valid_boolean_values_as_booleans(): void
    {
        $result = JyotishamApiService::normalizePlanetDetails([
            'response' => [
                [
                    'is_combust' => true,
                    'is_retrograde' => false,
                    'numeric_true' => 1,
                    'numeric_false' => 0,
                ],
            ],
        ]);

        $this->assertTrue($result['response'][0]['is_combust']);
        $this->assertFalse($result['response'][0]['is_retrograde']);
        $this->assertSame(1, $result['response'][0]['numeric_true']);
        $this->assertSame(0, $result['response'][0]['numeric_false']);
    }

    public function test_normalizes_documented_boolean_strings(): void
    {
        $result = JyotishamApiService::normalizePlanetDetails([
            'response' => [
                [
                    'is_combust' => 'true',
                    'is_retrograde' => 'false',
                ],
            ],
        ]);

        $this->assertTrue($result['response'][0]['is_combust']);
        $this->assertFalse($result['response'][0]['is_retrograde']);
    }

    public function test_normalizes_unavailable_values_in_nested_planet_records(): void
    {
        $result = JyotishamApiService::normalizePlanetDetails([
            'response' => [
                ['is_combust' => ' - '],
                ['is_retrograde' => '-'],
                ['is_combust' => null],
            ],
        ]);

        $this->assertNull($result['response'][0]['is_combust']);
        $this->assertNull($result['response'][1]['is_retrograde']);
        $this->assertNull($result['response'][2]['is_combust']);
    }

    public function test_preserves_unexpected_values_instead_of_coercing_them(): void
    {
        $result = JyotishamApiService::normalizePlanetDetails([
            'response' => [
                ['is_combust' => 'unknown'],
            ],
        ]);

        $this->assertSame('unknown', $result['response'][0]['is_combust']);
    }

    public function test_builds_all_nested_vimshottari_dasha_levels_in_order(): void
    {
        $hierarchy = JyotishamApiService::buildDashaHierarchy([
            [
                'planet' => 'Moon',
                'startDate' => '09/05/1993 00:00:00',
                'endDate' => '09/05/2003 00:00:00',
            ],
        ]);

        $this->assertSame(['Moon', 'Mars', 'Rahu', 'Jupiter', 'Saturn', 'Mercury', 'Ketu', 'Venus', 'Sun'], array_column($hierarchy['antardasha'], 'planet'));
        $this->assertCount(81, $hierarchy['paryantardasha']);
        $this->assertCount(729, $hierarchy['shookshamadasha']);
        $this->assertCount(6561, $hierarchy['pranadasha']);
        $this->assertSame('09/05/1993 00:00:00', $hierarchy['antardasha'][0]['startDate']);
        $this->assertSame('09/05/2003 00:00:00', $hierarchy['antardasha'][8]['endDate']);
    }

    public function test_builds_each_nested_level_for_every_parent_period(): void
    {
        $hierarchy = JyotishamApiService::buildDashaHierarchy([
            [
                'planet' => 'Moon',
                'startDate' => '09/05/1993 00:00:00',
                'endDate' => '09/05/2003 00:00:00',
            ],
            [
                'planet' => 'Mars',
                'startDate' => '09/05/2003 00:00:00',
                'endDate' => '09/05/2010 00:00:00',
            ],
        ]);

        $this->assertCount(18, $hierarchy['antardasha']);
        $this->assertCount(162, $hierarchy['paryantardasha']);
        $this->assertCount(1458, $hierarchy['shookshamadasha']);
        $this->assertCount(13122, $hierarchy['pranadasha']);
    }
}
