<?php

namespace App\Services\Repository;

use App\DataTransferObjects\RepositoryMetadata;
use App\Services\GitHost\GitHubApiClient;

class RepositoryInvestigator
{
    public function __construct(
        private GitHubApiClient $githubClient
    ) {}

    public function investigate(string $owner, string $repo): RepositoryMetadata
    {
        $repoData = $this->githubClient->getRepository($owner, $repo);
        $languages = $this->githubClient->getLanguages($owner, $repo);
        $contributors = $this->githubClient->getContributors($owner, $repo);

        // Check for common files
        $hasComposerJson = $this->githubClient->hasFile($owner, $repo, 'composer.json');
        $hasPackageJson = $this->githubClient->hasFile($owner, $repo, 'package.json');
        $hasGoMod = $this->githubClient->hasFile($owner, $repo, 'go.mod');

        return new RepositoryMetadata(
            owner: $repoData['owner']['login'],
            name: $repoData['name'],
            fullName: $repoData['full_name'],
            stars: $repoData['stargazers_count'] ?? 0,
            forks: $repoData['forks_count'] ?? 0,
            language: $repoData['language'] ?? null,
            license: $repoData['license']['spdx_id'] ?? null,
            openIssues: $repoData['open_issues_count'] ?? 0,
            contributorsCount: count($contributors),
            languages: $languages,
            hasComposerJson: $hasComposerJson,
            hasPackageJson: $hasPackageJson,
            hasGoMod: $hasGoMod,
            lastCommitAt: isset($repoData['pushed_at'])
                ? new \DateTime($repoData['pushed_at'])
                : null,
            rawData: $repoData,
        );
    }
}
