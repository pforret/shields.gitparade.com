<?php

namespace App\Services\GitHost;

use App\Exceptions\GitHubApiException;
use App\Exceptions\GitHubRateLimitException;
use App\Exceptions\RepositoryNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GitHubApiClient
{
    private const API_BASE = 'https://api.github.com';

    public function __construct(
        private ?string $token = null
    ) {
        $this->token = $token ?? config('services.github.token');
    }

    public function getRepository(string $owner, string $repo): array
    {
        $cacheKey = "github.repo.{$owner}.{$repo}";

        return Cache::remember($cacheKey, 3600, function () use ($owner, $repo) {
            return $this->request("repos/{$owner}/{$repo}");
        });
    }

    public function getLanguages(string $owner, string $repo): array
    {
        $cacheKey = "github.languages.{$owner}.{$repo}";

        return Cache::remember($cacheKey, 3600, function () use ($owner, $repo) {
            return $this->request("repos/{$owner}/{$repo}/languages");
        });
    }

    public function getContributors(string $owner, string $repo): array
    {
        $cacheKey = "github.contributors.{$owner}.{$repo}";

        return Cache::remember($cacheKey, 3600, function () use ($owner, $repo) {
            return $this->request("repos/{$owner}/{$repo}/contributors?per_page=100");
        });
    }

    public function hasFile(string $owner, string $repo, string $path): bool
    {
        $cacheKey = "github.file.{$owner}.{$repo}.{$path}";

        return Cache::remember($cacheKey, 7200, function () use ($owner, $repo, $path) {
            try {
                $this->request("repos/{$owner}/{$repo}/contents/{$path}");

                return true;
            } catch (\Exception $e) {
                return false;
            }
        });
    }

    private function request(string $endpoint): array
    {
        $response = Http::withToken($this->token)
            ->withHeaders([
                'Accept' => 'application/vnd.github.v3+json',
                'User-Agent' => 'GitParade-Shields',
            ])
            ->timeout(10)
            ->retry(3, 100)
            ->get(self::API_BASE.'/'.$endpoint);

        if ($response->status() === 404) {
            throw new RepositoryNotFoundException;
        }

        if ($response->status() === 403) {
            throw new GitHubRateLimitException;
        }

        if ($response->failed()) {
            throw new GitHubApiException(
                'GitHub API request failed: '.$response->body()
            );
        }

        return $response->json();
    }
}
