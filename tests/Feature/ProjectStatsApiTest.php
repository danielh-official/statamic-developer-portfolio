<?php

namespace Tests\Feature;

use Statamic\Facades\YAML;
use Tests\TestCase;

class ProjectStatsApiTest extends TestCase
{
    public function test_it_returns_a_total_and_tech_stack_breakdown(): void
    {
        $data = $this->getJson('/api/projects/stats')
            ->assertOk()
            ->assertJsonStructure(['total', 'tech_stack'])
            ->json();

        $entries = collect(glob(base_path('content/collections/projects/*.md')))
            ->map(fn ($path) => YAML::parse(explode("---\n", file_get_contents($path))[1]));

        $this->assertSame($entries->count(), $data['total']);

        $expected = $entries->flatMap(fn ($entry) => $entry['tech_stack'] ?? [])->countBy()->all();
        $actual = $data['tech_stack'];
        ksort($expected);
        ksort($actual);

        $this->assertSame($expected, $actual);
    }

    public function test_it_rate_limits_a_second_request_inside_the_window(): void
    {
        $this->getJson('/api/projects/stats')->assertOk();
        $this->getJson('/api/projects/stats')->assertStatus(429);
    }
}
