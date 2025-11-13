# PRP: GitParade Shields MVP Implementation

**Date:** 2025-11-13
**Feature:** Develop MVP for GitParade Shields Service
**Estimated Effort:** 65 hours (2 weeks)
**Confidence Score:** 8/10

---

## Executive Summary

Build the core MVP functionality for GitParade Shields, a web application that generates shields.io badge suggestions for Git repositories. Users enter a repository URL, the system investigates the repository metadata, and displays customized badge recommendations based on repository characteristics.

**Current State:** 60% foundation complete (authentication, settings, UI components)
**MVP Scope:** GitHub integration only (GitLab, Bitbucket in future phases)

**Core User Flow:**
1. User visits homepage → enters GitHub repository URL
2. System validates, parses, redirects to `/github/:owner/:repo`
3. Backend fetches repository metadata via GitHub API
4. System detects repo type (PHP/Composer, NPM/package.json, etc.)
5. Badge generator creates appropriate shield suggestions
6. Frontend displays badges with copy-to-clipboard markdown/HTML

---

## Context & Research Findings

### Codebase Analysis

**What Exists (Ready to Use):**
- ✅ Laravel 12 with Fortify authentication (login, register, 2FA, password reset)
- ✅ Vue 3 + TypeScript with Inertia.js integration
- ✅ 40+ pre-built Reka UI components (Button, Card, Dialog, Input, etc.)
- ✅ Tailwind CSS v4 for styling
- ✅ Wayfinder for type-safe route generation
- ✅ Pest PHP testing framework with existing patterns
- ✅ Database migrations and factories setup
- ✅ Error handling and validation patterns

**Existing Code Patterns to Follow:**

1. **Controller Pattern** (see `app/Http/Controllers/Settings/ProfileController.php`):
```php
class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return Inertia::render('settings/Profile', [
            'user' => $request->user(),
        ]);
    }

    public function update(ProfileUpdateRequest $request)
    {
        // Validation via Form Request
        // Business logic
        // Return with success/error
    }
}
```

2. **Inertia Page Pattern** (see `resources/js/pages/Dashboard.vue`):
```vue
<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

defineProps<{
  data: SomeType
}>()
</script>

<template>
  <AppLayout>
    <Head title="Page Title" />
    <!-- Content -->
  </AppLayout>
</template>
```

3. **Form Request Validation** (see `app/Http/Requests/Settings/ProfileUpdateRequest.php`):
```php
class ProfileUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ];
    }
}
```

**What's Missing (Must Build):**
- ❌ Repository model and migration
- ❌ Badge model and migration
- ❌ GitHub API client service
- ❌ Repository investigator service
- ❌ Badge suggestion engine
- ❌ Repository controller
- ❌ URL parsing and validation
- ❌ Welcome page with URL input form
- ❌ Repository display page
- ❌ Badge display components
- ❌ Caching layer for API responses

### External Research

#### GitHub API (REST v3)

**Official Documentation:** https://docs.github.com/en/rest

**Key Endpoints:**
1. **Repository Info:** `GET /repos/{owner}/{repo}`
   - Returns: stars, forks, language, description, license, etc.
   - Rate Limit: 60/hour (unauthenticated), 5000/hour (authenticated)

2. **Repository Languages:** `GET /repos/{owner}/{repo}/languages`
   - Returns: `{"PHP": 12345, "JavaScript": 6789}` (bytes per language)

3. **Contributors:** `GET /repos/{owner}/{repo}/contributors`
   - Returns: Array of contributors with contribution counts
   - Note: Limited to first 500 contributors

4. **Repository Content:** `GET /repos/{owner}/{repo}/contents/{path}`
   - Used to check for `composer.json`, `package.json`, `go.mod`, etc.

**Rate Limiting Best Practices:**
- Use authenticated requests (GitHub token in `.env`)
- Implement aggressive caching (1-6 hours)
- Handle 202 responses (stats still computing)
- Check `X-RateLimit-Remaining` header

**Example Response Structure:**
```json
{
  "name": "laravel",
  "full_name": "laravel/framework",
  "owner": {"login": "laravel"},
  "stargazers_count": 30000,
  "forks_count": 10000,
  "language": "PHP",
  "license": {"spdx_id": "MIT"},
  "open_issues_count": 50,
  "updated_at": "2025-11-13T10:00:00Z"
}
```

#### Shields.io Badge Structure

**Official Documentation:** https://shields.io/docs/static-badges

**Badge URL Format:**
```
https://img.shields.io/badge/{label}-{message}-{color}
```

**For GitHub-specific badges:**
```
https://img.shields.io/github/stars/{owner}/{repo}
https://img.shields.io/github/forks/{owner}/{repo}
https://img.shields.io/github/license/{owner}/{repo}
https://img.shields.io/github/languages/top/{owner}/{repo}
https://img.shields.io/github/contributors/{owner}/{repo}
https://img.shields.io/github/last-commit/{owner}/{repo}
https://img.shields.io/github/commit-activity/m/{owner}/{repo}
```

**For Packagist (PHP):**
```
https://img.shields.io/packagist/dt/{vendor}/{package}
https://img.shields.io/packagist/v/{vendor}/{package}
https://img.shields.io/packagist/stars/{vendor}/{package}
```

**For NPM:**
```
https://img.shields.io/npm/v/{package}
https://img.shields.io/npm/dm/{package}
```

**Markdown Format:**
```markdown
![GitHub Stars](https://img.shields.io/github/stars/owner/repo)
```

#### Laravel HTTP Client Patterns

**Documentation:** https://laravel.com/docs/12.x/http-client

**Best Practice Pattern:**
```php
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class GitHubClient
{
    public function getRepository(string $owner, string $repo): array
    {
        $cacheKey = "github.repo.{$owner}.{$repo}";

        return Cache::remember($cacheKey, 3600, function () use ($owner, $repo) {
            $response = Http::withToken(config('services.github.token'))
                ->timeout(10)
                ->retry(3, 100)
                ->get("https://api.github.com/repos/{$owner}/{$repo}");

            if ($response->failed()) {
                throw new \Exception("GitHub API failed");
            }

            return $response->json();
        });
    }
}
```

**Rate Limiting Package:** https://github.com/spatie/guzzle-rate-limiter-middleware
- Can throttle requests automatically
- Integrates with Laravel cache

---

## Technical Requirements

### Database Schema

#### Repositories Table
```php
Schema::create('repositories', function (Blueprint $table) {
    $table->id();
    $table->string('host'); // 'github', 'gitlab', etc.
    $table->string('owner');
    $table->string('name');
    $table->string('full_name')->unique(); // 'github/laravel/framework'
    $table->json('metadata')->nullable(); // Raw API response
    $table->string('primary_language')->nullable();
    $table->integer('stars')->default(0);
    $table->integer('forks')->default(0);
    $table->integer('contributors_count')->default(0);
    $table->string('license')->nullable();
    $table->timestamp('last_fetched_at')->nullable();
    $table->timestamps();

    $table->index(['host', 'owner', 'name']);
    $table->index('last_fetched_at');
});
```

#### Badges Table
```php
Schema::create('badges', function (Blueprint $table) {
    $table->id();
    $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
    $table->string('type'); // 'github_stars', 'packagist_downloads', etc.
    $table->string('label');
    $table->string('shield_url');
    $table->string('markdown');
    $table->string('html')->nullable();
    $table->integer('priority')->default(0); // Display order
    $table->boolean('is_active')->default(true);
    $table->timestamps();

    $table->index(['repository_id', 'type']);
});
```

### Models

#### Repository Model
```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Repository extends Model
{
    protected $fillable = [
        'host', 'owner', 'name', 'full_name', 'metadata',
        'primary_language', 'stars', 'forks', 'contributors_count',
        'license', 'last_fetched_at'
    ];

    protected $casts = [
        'metadata' => 'array',
        'last_fetched_at' => 'datetime',
    ];

    public function badges(): HasMany
    {
        return $this->hasMany(Badge::class);
    }

    public function needsRefresh(): bool
    {
        return $this->last_fetched_at === null
            || $this->last_fetched_at->lt(now()->subHour());
    }

    public function getMetadataValue(string $key, mixed $default = null): mixed
    {
        return data_get($this->metadata, $key, $default);
    }
}
```

#### Badge Model
```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Badge extends Model
{
    protected $fillable = [
        'repository_id', 'type', 'label', 'shield_url',
        'markdown', 'html', 'priority', 'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class);
    }
}
```

### Data Transfer Objects (DTOs)

```php
namespace App\DataTransferObjects;

readonly class RepositoryMetadata
{
    public function __construct(
        public string $owner,
        public string $name,
        public string $fullName,
        public int $stars,
        public int $forks,
        public ?string $language,
        public ?string $license,
        public int $openIssues,
        public int $contributorsCount,
        public array $languages,
        public bool $hasComposerJson,
        public bool $hasPackageJson,
        public bool $hasGoMod,
        public ?\DateTimeInterface $lastCommitAt,
        public array $rawData,
    ) {}
}
```

```php
namespace App\DataTransferObjects;

readonly class BadgeSuggestion
{
    public function __construct(
        public string $type,
        public string $label,
        public string $shieldUrl,
        public string $markdown,
        public string $html,
        public int $priority,
    ) {}
}
```

### Services

#### 1. GitHub API Client Service

```php
namespace App\Services\GitHost;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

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
            ->get(self::API_BASE . '/' . $endpoint);

        if ($response->status() === 404) {
            throw new \App\Exceptions\RepositoryNotFoundException();
        }

        if ($response->status() === 403) {
            throw new \App\Exceptions\GitHubRateLimitException();
        }

        if ($response->failed()) {
            throw new \App\Exceptions\GitHubApiException(
                "GitHub API request failed: " . $response->body()
            );
        }

        return $response->json();
    }
}
```

#### 2. Repository Investigator Service

```php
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
```

#### 3. Badge Generator Service

```php
namespace App\Services\Badge;

use App\DataTransferObjects\BadgeSuggestion;
use App\DataTransferObjects\RepositoryMetadata;

class BadgeGenerator
{
    /**
     * @return array<BadgeSuggestion>
     */
    public function generate(RepositoryMetadata $metadata): array
    {
        $badges = [];
        $priority = 100;

        // GitHub badges (always available)
        $badges[] = $this->createBadge(
            type: 'github_stars',
            label: 'GitHub Stars',
            url: "https://img.shields.io/github/stars/{$metadata->fullName}",
            priority: $priority--
        );

        if ($metadata->forks > 0) {
            $badges[] = $this->createBadge(
                type: 'github_forks',
                label: 'Forks',
                url: "https://img.shields.io/github/forks/{$metadata->fullName}",
                priority: $priority--
            );
        }

        $badges[] = $this->createBadge(
            type: 'github_last_commit',
            label: 'Last Commit',
            url: "https://img.shields.io/github/last-commit/{$metadata->fullName}",
            priority: $priority--
        );

        if ($metadata->language) {
            $badges[] = $this->createBadge(
                type: 'github_language',
                label: 'Top Language',
                url: "https://img.shields.io/github/languages/top/{$metadata->fullName}",
                priority: $priority--
            );
        }

        if ($metadata->contributorsCount > 2) {
            $badges[] = $this->createBadge(
                type: 'github_contributors',
                label: 'Contributors',
                url: "https://img.shields.io/github/contributors/{$metadata->fullName}",
                priority: $priority--
            );
        }

        if ($metadata->license) {
            $badges[] = $this->createBadge(
                type: 'github_license',
                label: 'License',
                url: "https://img.shields.io/github/license/{$metadata->fullName}",
                priority: $priority--
            );
        }

        $badges[] = $this->createBadge(
            type: 'github_commit_activity',
            label: 'Commit Activity',
            url: "https://img.shields.io/github/commit-activity/m/{$metadata->fullName}",
            priority: $priority--
        );

        // PHP/Composer badges
        if ($metadata->hasComposerJson && $metadata->language === 'PHP') {
            $vendor = strtolower($metadata->owner);
            $package = strtolower($metadata->name);

            $badges[] = $this->createBadge(
                type: 'packagist_downloads',
                label: 'Packagist Downloads',
                url: "https://img.shields.io/packagist/dt/{$vendor}/{$package}",
                priority: $priority--
            );

            $badges[] = $this->createBadge(
                type: 'packagist_version',
                label: 'Packagist Version',
                url: "https://img.shields.io/packagist/v/{$vendor}/{$package}",
                priority: $priority--
            );

            $badges[] = $this->createBadge(
                type: 'packagist_stars',
                label: 'Packagist Stars',
                url: "https://img.shields.io/packagist/stars/{$vendor}/{$package}",
                priority: $priority--
            );
        }

        // NPM badges
        if ($metadata->hasPackageJson && in_array($metadata->language, ['JavaScript', 'TypeScript'])) {
            $package = strtolower($metadata->name);

            $badges[] = $this->createBadge(
                type: 'npm_version',
                label: 'NPM Version',
                url: "https://img.shields.io/npm/v/{$package}",
                priority: $priority--
            );

            $badges[] = $this->createBadge(
                type: 'npm_downloads',
                label: 'NPM Downloads',
                url: "https://img.shields.io/npm/dm/{$package}",
                priority: $priority--
            );
        }

        return $badges;
    }

    private function createBadge(
        string $type,
        string $label,
        string $url,
        int $priority
    ): BadgeSuggestion {
        return new BadgeSuggestion(
            type: $type,
            label: $label,
            shieldUrl: $url,
            markdown: "![{$label}]({$url})",
            html: "<img src=\"{$url}\" alt=\"{$label}\">",
            priority: $priority
        );
    }
}
```

### Controller

```php
namespace App\Http\Controllers;

use App\Models\Repository;
use App\Services\Repository\RepositoryInvestigator;
use App\Services\Badge\BadgeGenerator;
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
        if (!$repository || $repository->needsRefresh()) {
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
                    ]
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

        if (!$parsed) {
            return back()->withErrors([
                'url' => 'Invalid repository URL. Please enter a valid GitHub repository URL.'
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
```

### Routes

Add to `routes/web.php`:
```php
use App\Http\Controllers\RepositoryController;

Route::post('/repository/submit', [RepositoryController::class, 'submit'])
    ->name('repository.submit');

Route::get('/{host}/{owner}/{repo}', [RepositoryController::class, 'show'])
    ->name('repository.show')
    ->where('host', 'github|gitlab|bitbucket');
```

### Frontend Components

#### Update Welcome.vue
```vue
<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'

defineProps<{
  canRegister: boolean
}>()

const form = useForm({
  url: '',
})

const submit = () => {
  form.post(route('repository.submit'), {
    preserveScroll: true,
  })
}
</script>

<template>
  <AppLayout>
    <Head title="GitParade Shields - Generate Badges for Your Repository" />

    <div class="container mx-auto px-4 py-16">
      <div class="max-w-2xl mx-auto text-center mb-12">
        <h1 class="text-4xl font-bold mb-4">
          Generate Beautiful Badges for Your Repository
        </h1>
        <p class="text-xl text-muted-foreground">
          Enter your GitHub repository URL and get customized shields.io badge suggestions
        </p>
      </div>

      <Card class="max-w-xl mx-auto">
        <CardHeader>
          <CardTitle>Enter Repository URL</CardTitle>
          <CardDescription>
            Paste a GitHub repository URL (e.g., https://github.com/laravel/framework)
          </CardDescription>
        </CardHeader>
        <CardContent>
          <form @submit.prevent="submit" class="space-y-4">
            <div>
              <Input
                v-model="form.url"
                type="url"
                placeholder="https://github.com/username/repository"
                :disabled="form.processing"
                class="w-full"
              />
              <p v-if="form.errors.url" class="text-sm text-destructive mt-2">
                {{ form.errors.url }}
              </p>
            </div>

            <Button
              type="submit"
              :disabled="form.processing || !form.url"
              class="w-full"
            >
              <template v-if="form.processing">
                Analyzing repository...
              </template>
              <template v-else>
                Generate Badges
              </template>
            </Button>
          </form>
        </CardContent>
      </Card>

      <div class="mt-16 max-w-4xl mx-auto">
        <h2 class="text-2xl font-semibold mb-6 text-center">Supported Badge Types</h2>
        <div class="grid md:grid-cols-3 gap-6">
          <Card>
            <CardHeader>
              <CardTitle class="text-lg">GitHub</CardTitle>
            </CardHeader>
            <CardContent class="text-sm text-muted-foreground">
              <ul class="space-y-1">
                <li>• Stars & Forks</li>
                <li>• Last Commit</li>
                <li>• Top Language</li>
                <li>• Contributors</li>
                <li>• License</li>
              </ul>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle class="text-lg">PHP / Composer</CardTitle>
            </CardHeader>
            <CardContent class="text-sm text-muted-foreground">
              <ul class="space-y-1">
                <li>• Packagist Downloads</li>
                <li>• Packagist Version</li>
                <li>• Packagist Stars</li>
              </ul>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle class="text-lg">NPM / JavaScript</CardTitle>
            </CardHeader>
            <CardContent class="text-sm text-muted-foreground">
              <ul class="space-y-1">
                <li>• NPM Version</li>
                <li>• NPM Downloads</li>
              </ul>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
```

#### Create Repository.vue
```vue
<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { CheckIcon, CopyIcon } from 'lucide-vue-next'

interface Badge {
  id: number
  type: string
  label: string
  shield_url: string
  markdown: string
  html: string
  priority: number
}

interface Repository {
  id: number
  host: string
  owner: string
  name: string
  full_name: string
  primary_language: string | null
  stars: number
  forks: number
  contributors_count: number
  license: string | null
  badges: Badge[]
}

const props = defineProps<{
  repository: Repository
}>()

const copiedBadge = ref<number | null>(null)

const copyToClipboard = async (text: string, badgeId: number) => {
  try {
    await navigator.clipboard.writeText(text)
    copiedBadge.value = badgeId
    setTimeout(() => {
      copiedBadge.value = null
    }, 2000)
  } catch (err) {
    console.error('Failed to copy:', err)
  }
}
</script>

<template>
  <AppLayout>
    <Head :title="`${repository.owner}/${repository.name} - Badge Suggestions`" />

    <div class="container mx-auto px-4 py-8">
      <div class="mb-8">
        <h1 class="text-3xl font-bold mb-2">
          {{ repository.owner }} / {{ repository.name }}
        </h1>
        <div class="flex items-center gap-4 text-muted-foreground">
          <span v-if="repository.primary_language">
            {{ repository.primary_language }}
          </span>
          <span>⭐ {{ repository.stars.toLocaleString() }}</span>
          <span>🍴 {{ repository.forks.toLocaleString() }}</span>
          <span v-if="repository.license">📄 {{ repository.license }}</span>
        </div>
      </div>

      <Card class="mb-8">
        <CardHeader>
          <CardTitle>Badge Preview</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="flex flex-wrap gap-2">
            <img
              v-for="badge in repository.badges"
              :key="badge.id"
              :src="badge.shield_url"
              :alt="badge.label"
              class="h-5"
            />
          </div>
        </CardContent>
      </Card>

      <div class="space-y-4">
        <h2 class="text-2xl font-semibold">Suggested Badges</h2>

        <Card
          v-for="badge in repository.badges"
          :key="badge.id"
        >
          <CardContent class="p-6">
            <div class="flex items-start justify-between gap-4">
              <div class="flex-1">
                <div class="flex items-center gap-3 mb-3">
                  <img
                    :src="badge.shield_url"
                    :alt="badge.label"
                    class="h-5"
                  />
                  <span class="font-medium">{{ badge.label }}</span>
                </div>

                <div class="space-y-2">
                  <div>
                    <div class="text-xs text-muted-foreground mb-1">Markdown</div>
                    <code class="text-xs bg-muted p-2 rounded block overflow-x-auto">
                      {{ badge.markdown }}
                    </code>
                  </div>
                </div>
              </div>

              <Button
                variant="outline"
                size="sm"
                @click="copyToClipboard(badge.markdown, badge.id)"
              >
                <CheckIcon v-if="copiedBadge === badge.id" class="h-4 w-4" />
                <CopyIcon v-else class="h-4 w-4" />
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  </AppLayout>
</template>
```

#### Create RepositoryError.vue
```vue
<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { AlertCircle } from 'lucide-vue-next'

defineProps<{
  error: string
  repository: {
    host: string
    owner: string
    name: string
  }
}>()
</script>

<template>
  <AppLayout>
    <Head title="Repository Error" />

    <div class="container mx-auto px-4 py-16">
      <Card class="max-w-lg mx-auto">
        <CardHeader>
          <div class="flex items-center gap-2 text-destructive">
            <AlertCircle class="h-5 w-5" />
            <CardTitle>Repository Not Found</CardTitle>
          </div>
        </CardHeader>
        <CardContent>
          <p class="mb-4">
            We couldn't fetch information for <strong>{{ repository.owner }}/{{ repository.name }}</strong>
          </p>
          <p class="text-sm text-muted-foreground mb-4">
            {{ error }}
          </p>
          <Button as="a" :href="route('home')" class="w-full">
            Try Another Repository
          </Button>
        </CardContent>
      </Card>
    </div>
  </AppLayout>
</template>
```

### Configuration

Add to `config/services.php`:
```php
'github' => [
    'token' => env('GITHUB_TOKEN'),
],
```

Add to `.env.example` and `.env`:
```
GITHUB_TOKEN=your_github_personal_access_token
```

### Exception Classes

```php
namespace App\Exceptions;

class RepositoryNotFoundException extends \Exception
{
    protected $message = 'Repository not found';
}

class GitHubRateLimitException extends \Exception
{
    protected $message = 'GitHub API rate limit exceeded. Please try again later.';
}

class GitHubApiException extends \Exception
{
    //
}
```

---

## Implementation Tasks (Ordered)

### Phase 1: Backend Foundation (8 hours)

1. **Create migrations** (1 hour)
   - [ ] `php artisan make:migration create_repositories_table`
   - [ ] `php artisan make:migration create_badges_table`
   - [ ] Run migrations: `php artisan migrate`

2. **Create models** (1 hour)
   - [ ] `php artisan make:model Repository`
   - [ ] `php artisan make:model Badge`
   - [ ] Add relationships, casts, methods

3. **Create DTOs** (1 hour)
   - [ ] Create `app/DataTransferObjects/RepositoryMetadata.php`
   - [ ] Create `app/DataTransferObjects/BadgeSuggestion.php`

4. **Create exception classes** (0.5 hours)
   - [ ] Create `app/Exceptions/RepositoryNotFoundException.php`
   - [ ] Create `app/Exceptions/GitHubRateLimitException.php`
   - [ ] Create `app/Exceptions/GitHubApiException.php`

5. **Setup GitHub configuration** (0.5 hours)
   - [ ] Add GitHub token config to `config/services.php`
   - [ ] Update `.env.example`
   - [ ] Document how to get GitHub token

6. **Create GitHub API client** (2 hours)
   - [ ] Create `app/Services/GitHost/GitHubApiClient.php`
   - [ ] Implement `getRepository()` method
   - [ ] Implement `getLanguages()` method
   - [ ] Implement `getContributors()` method
   - [ ] Implement `hasFile()` method
   - [ ] Add caching layer
   - [ ] Add error handling

7. **Create Repository Investigator** (2 hours)
   - [ ] Create `app/Services/Repository/RepositoryInvestigator.php`
   - [ ] Implement `investigate()` method
   - [ ] Map API responses to RepositoryMetadata DTO

### Phase 2: Badge Generation (4 hours)

8. **Create Badge Generator** (3 hours)
   - [ ] Create `app/Services/Badge/BadgeGenerator.php`
   - [ ] Implement GitHub badge generation
   - [ ] Implement PHP/Packagist badge generation
   - [ ] Implement NPM badge generation
   - [ ] Add priority system

9. **Test badge generation** (1 hour)
   - [ ] Test with PHP repository (e.g., laravel/framework)
   - [ ] Test with JavaScript repository (e.g., facebook/react)
   - [ ] Test with non-PHP/JS repository
   - [ ] Verify badge URLs work

### Phase 3: Controller & Routes (4 hours)

10. **Create controller** (2 hours)
    - [ ] `php artisan make:controller RepositoryController`
    - [ ] Implement `show()` method
    - [ ] Implement `submit()` method
    - [ ] Add URL parsing logic
    - [ ] Add error handling

11. **Setup routes** (0.5 hours)
    - [ ] Add routes to `routes/web.php`
    - [ ] Test route patterns with `php artisan route:list`

12. **Generate Wayfinder routes** (0.5 hours)
    - [ ] Create route definitions in `resources/js/routes/`
    - [ ] Run `npm run dev` to generate type-safe routes

13. **Test backend flow** (1 hour)
    - [ ] Test with browser: visit `/github/laravel/framework`
    - [ ] Verify database records created
    - [ ] Verify badges generated
    - [ ] Test error cases (invalid repo, rate limit)

### Phase 4: Frontend Implementation (8 hours)

14. **Update Welcome.vue** (2 hours)
    - [ ] Add URL input form
    - [ ] Integrate with Inertia form helper
    - [ ] Add validation feedback
    - [ ] Add badge type showcase section
    - [ ] Test form submission

15. **Create Repository.vue** (3 hours)
    - [ ] Create page component
    - [ ] Add repository info section
    - [ ] Add badge preview section
    - [ ] Create individual badge cards with copy buttons
    - [ ] Implement copy-to-clipboard functionality
    - [ ] Test with different repositories

16. **Create RepositoryError.vue** (1 hour)
    - [ ] Create error page component
    - [ ] Add error message display
    - [ ] Add "try again" button
    - [ ] Test error scenarios

17. **Test frontend flow** (2 hours)
    - [ ] Test complete user journey
    - [ ] Test on different screen sizes (mobile, tablet, desktop)
    - [ ] Test keyboard navigation
    - [ ] Test copy functionality on different browsers
    - [ ] Fix any UI/UX issues

### Phase 5: Testing & Polish (12 hours)

18. **Write backend tests** (6 hours)
    - [ ] Test GitHubApiClient with HTTP fakes
    - [ ] Test RepositoryInvestigator
    - [ ] Test BadgeGenerator
    - [ ] Test RepositoryController
    - [ ] Test URL parsing
    - [ ] Test error handling

19. **Write feature tests** (3 hours)
    - [ ] Test complete flow from URL submission to badge display
    - [ ] Test caching behavior
    - [ ] Test refresh logic
    - [ ] Test error scenarios

20. **Performance optimization** (2 hours)
    - [ ] Optimize database queries (eager loading)
    - [ ] Test cache effectiveness
    - [ ] Add database indexes if needed
    - [ ] Test with multiple concurrent requests

21. **Code quality** (1 hour)
    - [ ] Run Laravel Pint: `./vendor/bin/pint`
    - [ ] Run ESLint: `npm run lint`
    - [ ] Run Prettier: `npm run format`
    - [ ] Fix any code quality issues

### Phase 6: Documentation & Deployment Prep (3 hours)

22. **Update documentation** (2 hours)
    - [ ] Update README.md with feature description
    - [ ] Document how to get GitHub token
    - [ ] Document API rate limits
    - [ ] Add screenshots to README
    - [ ] Update CLAUDE.md with new architecture

23. **Deployment checklist** (1 hour)
    - [ ] Verify all migrations work on fresh database
    - [ ] Test with production-like environment variables
    - [ ] Verify caching works with Redis (if using)
    - [ ] Test error tracking (if integrated)
    - [ ] Create deployment guide

---

## Validation Gates

All validation gates must pass before considering the MVP complete.

### 1. Code Quality
```bash
# PHP code style (Laravel Pint)
./vendor/bin/pint --test

# Frontend linting
npm run lint

# Frontend formatting check
npm run format:check

# TypeScript compilation
npm run build
```

### 2. Backend Tests
```bash
# Run all tests
php artisan test

# Run with coverage (if configured)
php artisan test --coverage

# Specific test suites
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit

# Test specific features
php artisan test --filter=RepositoryController
php artisan test --filter=BadgeGenerator
```

### 3. Database Validation
```bash
# Fresh migration (should work without errors)
php artisan migrate:fresh

# With seeders (if created)
php artisan migrate:fresh --seed
```

### 4. Manual Testing Checklist

**Happy Path:**
- [ ] Visit homepage
- [ ] Enter valid GitHub URL: `https://github.com/laravel/framework`
- [ ] Verify redirect to `/github/laravel/framework`
- [ ] Verify badges display correctly
- [ ] Click "Copy" button on each badge
- [ ] Verify markdown is copied to clipboard
- [ ] Verify all badge images load

**PHP Repository:**
- [ ] Test with `https://github.com/laravel/framework`
- [ ] Verify Packagist badges appear
- [ ] Verify all badge URLs work

**JavaScript Repository:**
- [ ] Test with `https://github.com/facebook/react`
- [ ] Verify NPM badges appear (if package exists)
- [ ] Verify all badge URLs work

**Error Handling:**
- [ ] Test with invalid URL
- [ ] Test with non-existent repository
- [ ] Test with private repository (should show error)
- [ ] Verify error messages are user-friendly

**Caching:**
- [ ] Visit same repository twice
- [ ] Verify second visit is faster (cached)
- [ ] Check database `last_fetched_at` is set
- [ ] Wait 1+ hour, revisit, verify data refreshes

**Performance:**
- [ ] First visit completes in < 10 seconds
- [ ] Cached visit completes in < 1 second
- [ ] No N+1 query issues (check query log)

---

## References

### Official Documentation
- **GitHub REST API:** https://docs.github.com/en/rest
- **GitHub API - Repositories:** https://docs.github.com/en/rest/repos/repos
- **Shields.io Static Badges:** https://shields.io/docs/static-badges
- **Shields.io Badge List:** https://shields.io/
- **Laravel HTTP Client:** https://laravel.com/docs/12.x/http-client
- **Laravel Cache:** https://laravel.com/docs/12.x/cache
- **Inertia.js:** https://inertiajs.com/
- **Pest PHP:** https://pestphp.com/

### Code Examples
- **Existing Controller Pattern:** `app/Http/Controllers/Settings/ProfileController.php`
- **Existing Form Request:** `app/Http/Requests/Settings/ProfileUpdateRequest.php`
- **Existing Inertia Page:** `resources/js/pages/Dashboard.vue`
- **Existing Component:** `resources/js/components/ui/button/`

### External Resources
- **GitHub API Rate Limiting:** https://docs.github.com/en/rest/using-the-rest-api/rate-limits-for-the-rest-api
- **Spatie Rate Limiter:** https://github.com/spatie/guzzle-rate-limiter-middleware
- **Laravel News - HTTP Client:** https://laravel-news.com/http-client

---

## Risk Assessment & Gotchas

### GitHub API Rate Limiting
**Risk:** High
**Impact:** Users can't generate badges if rate limit exceeded

**Mitigation:**
- ✅ Use authenticated requests (5000/hour vs 60/hour)
- ✅ Implement aggressive caching (1-6 hours)
- ✅ Show user-friendly error message when rate limited
- ✅ Consider queueing refresh requests for popular repos

### Repository File Detection
**Risk:** Medium
**Impact:** Incorrect badge suggestions (e.g., suggesting Packagist for non-Composer PHP projects)

**Mitigation:**
- ✅ Cache file existence checks separately (longer TTL)
- ✅ Cross-reference with primary language
- ✅ Handle 404s gracefully for `hasFile()` checks

### Shields.io Badge Availability
**Risk:** Low
**Impact:** Some generated badge URLs may not work (e.g., package not on Packagist)

**Mitigation:**
- ⚠️ Note: We generate URLs optimistically; shields.io handles non-existent resources
- ✅ Document in UI that some badges may not work for unpublished packages
- 💡 Future: Validate package existence on Packagist/NPM before suggesting

### Large Repositories
**Risk:** Medium
**Impact:** GitHub API may return 202 (computing stats) or timeout

**Mitigation:**
- ✅ Set reasonable HTTP timeout (10 seconds)
- ✅ Retry logic (3 attempts)
- ✅ Show loading state to user
- 💡 Future: Queue background job for 202 responses

### Database Growth
**Risk:** Low (MVP)
**Impact:** Database could grow large with many repositories

**Mitigation:**
- 💡 Future: Add job to clean up old/unused repositories
- 💡 Future: Add analytics to track popular repositories

### Package Name Assumptions
**Risk:** Medium
**Impact:** Packagist/NPM package names might differ from GitHub repo names

**Mitigation:**
- ✅ Use lowercase owner/repo for Packagist (common convention)
- ✅ Use lowercase repo name for NPM (common convention)
- ⚠️ Accept that some badges won't work (shields.io handles gracefully)
- 💡 Future: Parse composer.json/package.json to get actual package names

### TypeScript Type Safety
**Risk:** Low
**Impact:** Type mismatches between backend and frontend

**Mitigation:**
- ✅ Use Wayfinder for type-safe routes
- ✅ Define TypeScript interfaces for all Inertia props
- ✅ Run `npm run build` to catch type errors

---

## Success Criteria

The MVP is complete when:

1. ✅ User can enter a GitHub repository URL on the homepage
2. ✅ System investigates the repository and detects its type
3. ✅ Appropriate badge suggestions are generated and displayed
4. ✅ User can copy badge markdown with one click
5. ✅ Badge images display correctly in the preview
6. ✅ Error handling works for invalid/private repositories
7. ✅ Caching prevents excessive GitHub API calls
8. ✅ All validation gates pass (code quality, tests, manual testing)
9. ✅ Documentation is updated
10. ✅ Application is ready for deployment

---

## Out of Scope (Future Phases)

- GitLab, Bitbucket, Gitea support
- User accounts and saved repositories
- Custom badge creation
- GitHub Actions workflow detection
- Badge analytics/tracking
- API endpoint for programmatic access
- Batch badge generation for multiple repos
- Badge customization (colors, styles)
- Repository comparison
- Trending repositories showcase

---

## Confidence Score: 8/10

**Rationale:**

**Strengths (+8):**
- ✅ Complete codebase understanding with existing patterns
- ✅ All external APIs documented with examples
- ✅ Clear, executable implementation steps
- ✅ Comprehensive code examples provided
- ✅ All necessary services and DTOs designed
- ✅ Frontend components fully specified
- ✅ Testing strategy defined
- ✅ Error handling addressed

**Risk Factors (-2):**
- ⚠️ GitHub API rate limiting could cause issues if not tested thoroughly
- ⚠️ Package name assumptions (Packagist/NPM) may need refinement
- ⚠️ Some edge cases (very large repos, 202 responses) may surface during testing

**Recommendation:** Implement in order, validate each phase, monitor GitHub API usage closely during development.
