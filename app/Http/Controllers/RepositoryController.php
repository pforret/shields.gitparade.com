<?php

namespace App\Http\Controllers;

use App\Models\Repository;
use App\Services\Badge\BadgeGenerator;
use App\Services\Repository\RepositoryInvestigator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RepositoryController extends Controller
{
    public function __construct(
        private RepositoryInvestigator $investigator,
        private BadgeGenerator $badgeGenerator
    ) {}

    public function show(string $host, string $owner, string $repo): Response
    {
        // Only support GitHub for MVP
        if ($host !== 'github') {
            abort(404, 'Only GitHub repositories are supported');
        }

        $fullName = "{$host}/{$owner}/{$repo}";

        // Find or create repository
        $repository = Repository::where('full_name', $fullName)->first();

        // Investigate if new or needs refresh
        if (! $repository || $repository->needsRefresh()) {
            try {
                $metadata = $this->investigator->investigate($owner, $repo);

                $repository = Repository::updateOrCreate(
                    ['full_name' => $fullName],
                    [
                        'host' => $host,
                        'owner' => $owner,
                        'name' => $repo,
                        'metadata' => $metadata->rawData,
                        'primary_language' => $metadata->language,
                        'stars' => $metadata->stars,
                        'forks' => $metadata->forks,
                        'contributors_count' => $metadata->contributorsCount,
                        'license' => $metadata->license,
                        'last_fetched_at' => now(),
                    ]
                );

                // Generate badges
                $badgeSuggestions = $this->badgeGenerator->generate($metadata);

                // Delete old badges and create new ones
                $repository->badges()->delete();

                foreach ($badgeSuggestions as $suggestion) {
                    $repository->badges()->create([
                        'type' => $suggestion->type,
                        'label' => $suggestion->label,
                        'shield_url' => $suggestion->shieldUrl,
                        'markdown' => $suggestion->markdown,
                        'html' => $suggestion->html,
                        'priority' => $suggestion->priority,
                    ]);
                }
            } catch (\Exception $e) {
                return Inertia::render('RepositoryError', [
                    'error' => $e->getMessage(),
                    'repository' => [
                        'host' => $host,
                        'owner' => $owner,
                        'name' => $repo,
                    ],
                ]);
            }
        }

        return Inertia::render('Repository', [
            'repository' => $repository->load('badges'),
        ]);
    }

    public function submit(Request $request)
    {
        $request->validate([
            'url' => 'required|url',
        ]);

        // Parse the URL
        $parsed = $this->parseRepositoryUrl($request->url);

        if (! $parsed) {
            return back()->withErrors([
                'url' => 'Invalid repository URL. Please enter a valid GitHub repository URL.',
            ]);
        }

        // Redirect to repository page
        return redirect()->route('repository.show', [
            'host' => $parsed['host'],
            'owner' => $parsed['owner'],
            'repo' => $parsed['repo'],
        ]);
    }

    private function parseRepositoryUrl(string $url): ?array
    {
        // Remove .git suffix if present
        $url = preg_replace('/\.git$/', '', $url);

        // GitHub patterns
        if (preg_match('#github\.com/([^/]+)/([^/]+)#', $url, $matches)) {
            return [
                'host' => 'github',
                'owner' => $matches[1],
                'repo' => $matches[2],
            ];
        }

        // Could add GitLab, Bitbucket patterns here in future

        return null;
    }
}
