<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Statamic\Facades\Entry;

class ProjectStatsController extends Controller
{
    // ponytail: no cache. Stache reads are in-memory and this is a handful of
    // entries. Add response caching when the collection gets big.
    public function __invoke(): array
    {
        $projects = Entry::whereCollection('projects');

        return [
            'total' => $projects->count(),
            'tech_stack' => $projects
                ->flatMap(fn ($entry) => $entry->value('tech_stack') ?? [])
                ->countBy()
                ->sortDesc(),
        ];
    }
}
