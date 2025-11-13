# GitParade Shields - Architecture Diagram

## Current Architecture (What Exists)

```
┌─────────────────────────────────────────────────────────────────────────┐
│                          FRONTEND (Vue 3 + TypeScript)                   │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                           │
│  resources/js/pages/                    resources/js/components/         │
│  ├── Welcome.vue ─────────────┐        ├── UI Components (40+)          │
│  ├── Dashboard.vue            │        │   ├── Button, Input, Label     │
│  ├── auth/*                   │        │   ├── Card, Dialog, Modal      │
│  └── settings/*               │        │   ├── Badge, Avatar            │
│                               │        │   ├── Sidebar, Menu            │
│  Inertia.js Bridge            │        │   └── Spinners, Skeleton       │
│  ├── Form helper              │        │                                 │
│  ├── usePage()                │        │ App Layout Components          │
│  └── Link navigation           │        ├── AppLayout.vue               │
│                               │        ├── AppSidebar.vue              │
│  Composables                  │        ├── AppHeader.vue               │
│  ├── useAppearance()          │        └── SettingsLayout.vue          │
│  ├── useInitials()            │                                        │
│  └── useTwoFactorAuth()       │        Styling                         │
│                               │        ├── Tailwind CSS v4             │
│                               │        ├── Custom CSS                  │
│                               │        └── Responsive Design           │
└─────────────────────────────────────────────────────────────────────────┘
                                ▲
                    HTTP (via Inertia.js)
                                │
                                │
┌─────────────────────────────────────────────────────────────────────────┐
│                      BACKEND (Laravel 12 + PHP 8.2)                     │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                           │
│  ROUTING LAYER                                                           │
│  ├── routes/web.php                                                      │
│  │   ├── GET /                    → Welcome page                        │
│  │   ├── GET /dashboard           → Dashboard (auth)                    │
│  │   └── require settings.php                                           │
│  │                                                                       │
│  └── routes/settings.php                                                │
│      ├── GET /settings/profile    → ProfileController@edit              │
│      ├── PATCH /settings/profile  → ProfileController@update            │
│      ├── GET /settings/password   → PasswordController@edit             │
│      ├── PUT /settings/password   → PasswordController@update           │
│      ├── GET /settings/two-factor → TwoFactorController@show            │
│      └── GET /settings/appearance → Appearance settings page            │
│                                                                           │
│  HTTP CONTROLLER LAYER                                                   │
│  ├── app/Http/Controllers/Controller.php (base)                         │
│  │                                                                       │
│  └── app/Http/Controllers/Settings/                                     │
│      ├── ProfileController                                              │
│      ├── PasswordController                                             │
│      └── TwoFactorAuthenticationController                              │
│                                                                           │
│  MIDDLEWARE LAYER                                                        │
│  ├── app/Http/Middleware/HandleInertiaRequests.php                      │
│  │   └── Shares auth, config, quote data with frontend                 │
│  │                                                                       │
│  └── app/Http/Middleware/HandleAppearance.php                           │
│      └── Sets appearance cookie from Inertia                            │
│                                                                           │
│  REQUEST VALIDATION LAYER                                                │
│  └── app/Http/Requests/Settings/                                        │
│      ├── ProfileUpdateRequest                                           │
│      └── TwoFactorAuthenticationRequest                                 │
│                                                                           │
│  AUTHENTICATION (via Laravel Fortify)                                    │
│  ├── app/Actions/Fortify/CreateNewUser.php                              │
│  ├── app/Actions/Fortify/ResetUserPassword.php                          │
│  ├── app/Actions/Fortify/PasswordValidationRules.php                    │
│  │                                                                       │
│  └── Authentication Routes (auto-managed by Fortify)                    │
│      ├── Login, Register, Password Reset                                │
│      ├── 2FA Setup, QR Code, Recovery Codes                             │
│      └── Email Verification                                             │
│                                                                           │
│  MODEL LAYER                                                             │
│  └── app/Models/User.php                                                │
│      ├── HasFactory, Notifiable, TwoFactorAuthenticatable               │
│      └── Relations: password_resets, sessions, two_factor_*             │
│                                                                           │
│  PROVIDER LAYER                                                          │
│  ├── app/Providers/AppServiceProvider.php                               │
│  └── app/Providers/FortifyServiceProvider.php                           │
│                                                                           │
│  DATABASE LAYER                                                          │
│  ├── database/migrations/                                               │
│  │   ├── create_users_table.php                                         │
│  │   ├── add_two_factor_columns_to_users_table.php                      │
│  │   ├── create_sessions_table.php                                      │
│  │   ├── create_cache_table.php                                         │
│  │   └── create_jobs_table.php                                          │
│  │                                                                       │
│  ├── database/factories/UserFactory.php                                 │
│  └── database/seeders/                                                  │
│                                                                           │
│  Configuration Files                                                    │
│  ├── config/app.php              (app name, timezone, etc.)             │
│  ├── config/auth.php             (auth guards, passwords)               │
│  ├── config/fortify.php          (2FA, features)                        │
│  ├── config/database.php         (SQLite)                               │
│  ├── config/cache.php            (database)                             │
│  ├── config/queue.php            (database)                             │
│  ├── config/session.php          (database sessions)                    │
│  └── config/services.php         (AWS, Slack, etc.)                     │
└─────────────────────────────────────────────────────────────────────────┘
                                │
                                ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                       DATABASE (SQLite by default)                       │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                           │
│  Tables:                                                                 │
│  ├── users                    (id, name, email, password, 2fa_*)        │
│  ├── password_reset_tokens    (email, token, created_at)                │
│  ├── sessions                 (id, user_id, payload, last_activity)     │
│  ├── jobs                     (id, queue, payload, created_at)          │
│  └── cache                    (key, value, expiration)                  │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## MVP Architecture (What Needs to Be Built)

```
┌─────────────────────────────────────────────────────────────────────────┐
│                  FRONTEND ADDITIONS (Vue 3 + TypeScript)                 │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                           │
│  pages/                                                                  │
│  ├── Welcome.vue (MODIFY) ◄─── Add repository URL input form            │
│  │   └── RepositoryForm component                                       │
│  │                                                                       │
│  └── Repository.vue (NEW) ◄─── Show badges for analyzed repo            │
│      ├── Repository metadata display                                    │
│      ├── Badge cards with copy-to-clipboard                             │
│      ├── Category tabs for organization                                 │
│      └── Loading & error states                                         │
│                                                                           │
│  components/ (NEW)                                                       │
│  ├── RepositoryForm.vue                                                  │
│  │   └── URL input, validation, loading state                           │
│  │                                                                       │
│  ├── RepositoryBadges.vue                                                │
│  │   └── Container for badge cards, category tabs                       │
│  │                                                                       │
│  ├── BadgeCard.vue                                                       │
│  │   ├── Badge name, category, markdown display                         │
│  │   ├── Copy button                                                    │
│  │   └── Preview/info section                                           │
│  │                                                                       │
│  ├── BadgeCopyButton.vue                                                 │
│  │   └── Copy to clipboard with visual feedback                         │
│  │                                                                       │
│  ├── RepositoryInfo.vue                                                  │
│  │   └── Display repo metadata (stars, language, contributors, etc.)    │
│  │                                                                       │
│  └── BadgeCategoryTabs.vue                                               │
│      └── Organize badges by category                                    │
│                                                                           │
│  composables/ (NEW)                                                      │
│  ├── useRepositoryAnalysis.ts                                            │
│  │   ├── Loading state management                                       │
│  │   ├── Repository data state                                          │
│  │   └── Error state management                                         │
│  │                                                                       │
│  ├── useGitHostDetection.ts                                              │
│  │   ├── Parse repository URLs                                          │
│  │   ├── Extract owner/repo from URL                                    │
│  │   └── Detect Git host (GitHub, GitLab, etc.)                         │
│  │                                                                       │
│  └── useBadgeClipboard.ts                                                │
│      ├── Copy to clipboard with feedback                                │
│      └── Format badge markdown                                          │
│                                                                           │
│  Styling & Assets                                                       │
│  ├── Loading spinner component                                          │
│  ├── Error message styling                                              │
│  ├── Badge card layouts                                                 │
│  └── Responsive design for mobile                                       │
└─────────────────────────────────────────────────────────────────────────┘
                                ▲
                    HTTP (via Inertia.js)
                    POST /repositories/resolve
                    GET /{host}/{owner}/{repo}
                                │
                                │
┌─────────────────────────────────────────────────────────────────────────┐
│              BACKEND ADDITIONS (Laravel 12 + PHP 8.2)                    │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                           │
│  ROUTING LAYER ADDITIONS                                                 │
│  ├── routes/web.php (ADD)                                                │
│  │   ├── POST /repositories/resolve                                     │
│  │   │   └── RepositoryController@resolveUrl                           │
│  │   │                                                                   │
│  │   └── GET /{gitHost}/{owner}/{repo}                                  │
│  │       └── RepositoryController@show                                  │
│  │                                                                       │
│  └── routes/api.php (NEW if needed)                                      │
│      └── POST /api/repositories/analyze (optional)                      │
│                                                                           │
│  CONTROLLER LAYER ADDITIONS                                              │
│  ├── app/Http/Controllers/RepositoryController.php (NEW)                 │
│  │   ├── resolveUrl($request)  ← Parse URL, redirect                    │
│  │   └── show($gitHost, $owner, $repo) ← Analyze & show badges          │
│  │                                                                       │
│  └── app/Http/Controllers/API/RepositoryApiController.php (NEW)          │
│      └── analyze($request) ← API endpoint for analysis                   │
│                                                                           │
│  REQUEST VALIDATION ADDITIONS                                            │
│  ├── app/Http/Requests/StoreRepositoryRequest.php (NEW)                  │
│  │   └── Validate repository URL format                                 │
│  │                                                                       │
│  └── app/Http/Requests/AnalyzeRepositoryRequest.php (NEW)                │
│      └── Validate analysis parameters                                   │
│                                                                           │
│  SERVICE LAYER (NEW DIRECTORY: app/Services/)                            │
│  │                                                                       │
│  ├── app/Services/GitHosts/ (NEW)                                        │
│  │   ├── Contracts/GitHostInterface.php                                 │
│  │   │   ├── getRepositoryMetadata($owner, $repo)                       │
│  │   │   ├── getRepositoryFiles($owner, $repo)                          │
│  │   │   └── getMainLanguage($owner, $repo)                             │
│  │   │                                                                   │
│  │   ├── GitHub/                                                        │
│  │   │   ├── GitHubApiClient.php                                        │
│  │   │   │   ├── getRepository($owner, $repo)                           │
│  │   │   │   ├── getRepositoryFiles($owner, $repo)                      │
│  │   │   │   ├── checkFileExists($owner, $repo, $path)                  │
│  │   │   │   ├── getWorkflows($owner, $repo)                            │
│  │   │   │   └── getMainLanguage($owner, $repo)                         │
│  │   │   │                                                               │
│  │   │   └── GitHubRepositoryInvestigator.php                            │
│  │   │       ├── investigate($owner, $repo)                             │
│  │   │       ├── detectRepositoryType()                                 │
│  │   │       ├── hasComposerJson()                                      │
│  │   │       ├── hasPackageJson()                                       │
│  │   │       └── return RepositoryDTO                                   │
│  │   │                                                                   │
│  │   ├── GitLab/ (OPTIONAL for MVP)                                      │
│  │   │   ├── GitLabApiClient.php                                        │
│  │   │   └── GitLabRepositoryInvestigator.php                            │
│  │   │                                                                   │
│  │   ├── Gitea/ (OPTIONAL for MVP)                                       │
│  │   ├── Bitbucket/ (OPTIONAL for MVP)                                   │
│  │   │                                                                   │
│  │   └── GitHostFactory.php                                              │
│  │       └── createHost($host_name) → GitHostInterface                   │
│  │                                                                       │
│  ├── app/Services/RepositoryTypeDetector.php (NEW)                        │
│  │   ├── detectType($repository_dto)                                    │
│  │   ├── detectLanguage()                                               │
│  │   └── return RepositoryType enum                                     │
│  │                                                                       │
│  ├── app/Services/BadgeSuggester.php (NEW)                                │
│  │   ├── suggestBadges($repository)                                     │
│  │   ├── prioritizeBadges($badges)                                      │
│  │   └── return Collection<BadgeDTO>                                    │
│  │                                                                       │
│  ├── app/Services/BadgeSuggestion/ (NEW)                                  │
│  │   ├── GitHubBadgeSuggester.php                                        │
│  │   │   ├── suggestStars(), suggestCommits()                           │
│  │   │   ├── suggestLanguage(), suggestLicense()                        │
│  │   │   └── suggestActions(), suggestContributors()                    │
│  │   │                                                                   │
│  │   ├── PHPBadgeSuggester.php                                           │
│  │   │   ├── suggestPackagistDownloads()                                │
│  │   │   ├── suggestPackagistStars()                                    │
│  │   │   └── suggestPackagistVersion()                                  │
│  │   │                                                                   │
│  │   ├── NPMBadgeSuggester.php                                           │
│  │   │   ├── suggestNpmVersion()                                        │
│  │   │   └── suggestJSRVersion()                                        │
│  │   │                                                                   │
│  │   ├── GoBadgeSuggester.php                                            │
│  │   │   └── suggestGoPkgOsarch()                                       │
│  │   │                                                                   │
│  │   └── AbstractBadgeSuggester.php                                      │
│  │       └── Common logic for all suggesters                            │
│  │                                                                       │
│  └── app/Services/UrlParser.php (NEW)                                     │
│      ├── parseUrl($url)                                                 │
│      ├── extractGitHost()                                               │
│      ├── extractOwner()                                                 │
│      ├── extractRepo()                                                  │
│      └── validateUrl()                                                  │
│                                                                           │
│  MODEL LAYER ADDITIONS                                                   │
│  ├── app/Models/Repository.php (NEW)                                     │
│  │   ├── belongsTo(User) [optional: if tracking user history]           │
│  │   ├── hasMany(Badge)                                                 │
│  │   ├── Properties: git_host, owner, name, url, description,           │
│  │   │             main_language, stars, contributors_count,            │
│  │   │             last_commit_date, has_license, license_type,         │
│  │   │             has_actions, detected_type, composer_json,           │
│  │   │             package_json, go_mod, cargo_toml, cached_until       │
│  │   └── Methods: isPhpRepo(), isNpmRepo(), isGoRepo(), etc.            │
│  │                                                                       │
│  └── app/Models/Badge.php (NEW)                                          │
│      ├── belongsTo(Repository)                                          │
│      ├── Properties: repository_id, badge_name, badge_category,         │
│      │             markdown, shields_io_url, reason                     │
│      └── Methods: getCopyText(), getPreviewUrl(), etc.                  │
│                                                                           │
│  DTO LAYER (NEW DIRECTORY: app/DTOs/)                                    │
│  ├── app/DTOs/RepositoryDTO.php (NEW)                                    │
│  │   ├── git_host, owner, name, url                                     │
│  │   ├── main_language, stars, contributors_count                       │
│  │   ├── last_commit_date, license, has_actions                         │
│  │   ├── detected_type, file_flags (hasComposerJson, etc.)              │
│  │   └── metadata array for extra data                                  │
│  │                                                                       │
│  └── app/DTOs/BadgeDTO.php (NEW)                                         │
│      ├── name, category, reason                                         │
│      ├── markdown, shields_io_url                                       │
│      ├── priority, tags                                                 │
│      └── metadata array                                                 │
│                                                                           │
│  CONFIGURATION ADDITIONS                                                 │
│  ├── config/git-hosts.php (NEW)                                          │
│  │   ├── github:                                                        │
│  │   │   ├── api_url, token, rate_limit                                 │
│  │   │   └── cache_ttl, endpoints                                       │
│  │   ├── gitlab:                                                        │
│  │   ├── gitea:                                                         │
│  │   └── bitbucket:                                                     │
│  │                                                                       │
│  ├── config/services.php (EXTEND)                                        │
│  │   └── Add git host credentials                                       │
│  │                                                                       │
│  └── .env.example (ADD)                                                  │
│      ├── GITHUB_API_TOKEN=                                              │
│      ├── GITLAB_API_TOKEN=                                              │
│      ├── GITEA_API_URL=                                                 │
│      ├── BITBUCKET_API_TOKEN=                                           │
│      ├── REPOSITORY_CACHE_TTL=3600                                      │
│      └── SHIELDS_IO_BASE_URL=https://img.shields.io                     │
│                                                                           │
│  DATABASE LAYER ADDITIONS                                                │
│  ├── database/migrations/                                               │
│  │   ├── create_repositories_table.php (NEW)                            │
│  │   └── create_badges_table.php (NEW)                                  │
│  │                                                                       │
│  ├── database/factories/                                                │
│  │   ├── RepositoryFactory.php (NEW)                                    │
│  │   └── BadgeFactory.php (NEW)                                         │
│  │                                                                       │
│  └── database/seeders/                                                  │
│      └── RepositorySeeder.php (NEW - optional)                          │
│                                                                           │
│  TESTING ADDITIONS                                                       │
│  ├── tests/Feature/Repository/ (NEW)                                     │
│  │   ├── ResolveUrlTest.php                                             │
│  │   ├── ShowRepositoryTest.php                                         │
│  │   └── BadgeSuggestionTest.php                                        │
│  │                                                                       │
│  ├── tests/Unit/Services/ (NEW)                                          │
│  │   ├── RepositoryTypeDetectorTest.php                                 │
│  │   ├── BadgeSuggesterTest.php                                         │
│  │   ├── UrlParserTest.php                                              │
│  │   └── GitHubRepositoryInvestigatorTest.php                           │
│  │                                                                       │
│  └── tests/Feature/Integration/ (NEW)                                    │
│      └── GitHub/GitHubApiClientTest.php                                 │
│                                                                           │
│  CACHE LAYER (NEW)                                                       │
│  ├── Cache repository metadata (60-120 min TTL)                          │
│  ├── Cache badge suggestions                                            │
│  └── Use Laravel cache facade                                           │
│                                                                           │
│  EXCEPTION HANDLING (NEW)                                                │
│  ├── app/Exceptions/RepositoryNotFoundException.php                      │
│  ├── app/Exceptions/GitHostException.php                                 │
│  ├── app/Exceptions/ApiRateLimitException.php                            │
│  └── Custom exception handlers                                          │
└─────────────────────────────────────────────────────────────────────────┘
                                │
                                ▼
┌─────────────────────────────────────────────────────────────────────────┐
│              DATABASE ADDITIONS (SQLite by default)                      │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                           │
│  Tables:                                                                 │
│  ├── repositories (NEW)                                                  │
│  │   ├── id (pk)                                                        │
│  │   ├── git_host (string: github, gitlab, gitea, bitbucket)            │
│  │   ├── owner, name, url                                               │
│  │   ├── description, main_language                                     │
│  │   ├── stars, contributors_count, last_commit_date                    │
│  │   ├── has_license, license_type, has_actions                         │
│  │   ├── detected_type, composer_json, package_json, go_mod, cargo_toml │
│  │   ├── cached_until (timestamp)                                       │
│  │   ├── created_at, updated_at                                         │
│  │   └── (optional: user_id FK if tracking user history)               │
│  │                                                                       │
│  └── badges (NEW)                                                        │
│      ├── id (pk)                                                        │
│      ├── repository_id (fk)                                             │
│      ├── badge_name (string)                                            │
│      ├── badge_category (string)                                        │
│      ├── markdown (text)                                                │
│      ├── shields_io_url (string)                                        │
│      ├── reason (text)                                                  │
│      └── created_at, updated_at                                         │
│                                                                           │
│  Indexes:                                                               │
│  ├── repositories: (git_host, owner, name) UNIQUE                       │
│  ├── repositories: cached_until                                         │
│  └── badges: repository_id                                              │
└─────────────────────────────────────────────────────────────────────────┘
                                │
                                ▼
┌─────────────────────────────────────────────────────────────────────────┐
│              EXTERNAL API INTEGRATIONS (NEW)                             │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                           │
│  GitHub API                                                              │
│  ├── REST API v3: https://api.github.com                                │
│  │   ├── GET /repos/{owner}/{repo}                                      │
│  │   ├── GET /repos/{owner}/{repo}/contents/{path}                      │
│  │   ├── GET /repos/{owner}/{repo}/topics                               │
│  │   ├── GET /repos/{owner}/{repo}/languages                            │
│  │   └── GET /repos/{owner}/{repo}/actions/workflows                    │
│  │                                                                       │
│  └── Authentication: Personal Access Token or OAuth                     │
│                                                                           │
│  Shields.io (Badge URLs - no auth needed)                                │
│  └── https://img.shields.io/{format}/{params}                           │
│                                                                           │
│  GitLab API (OPTIONAL)                                                   │
│  ├── https://gitlab.com/api/v4                                          │
│  └── Similar endpoints to GitHub                                        │
│                                                                           │
│  Gitea API (OPTIONAL)                                                    │
│  ├── Self-hosted or gitea.io                                            │
│  └── Similar endpoints                                                  │
│                                                                           │
│  Bitbucket API (OPTIONAL)                                                │
│  ├── https://api.bitbucket.org                                          │
│  └── Similar endpoints                                                  │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## Data Flow Diagram - MVP

```
User Action Flow:
══════════════════════════════════════════════════════════════════════════════

1. USER ENTERS URL
   │
   ├─ Welcome.vue
   │   └─ RepositoryForm.vue
   │       └─ Input: "https://github.com/pforret/bashew"
   │
   └─ Form Validation
       ├─ useGitHostDetection()
       │   └─ Extracts: git_host="github", owner="pforret", repo="bashew"
       │
       └─ Submit to: POST /repositories/resolve


2. SERVER PROCESSES URL
   │
   ├─ RepositoryController@resolveUrl()
   │   ├─ StoreRepositoryRequest validates input
   │   ├─ UrlParser extracts components
   │   ├─ GitHostFactory creates GitHub handler
   │   │
   │   └─ Redirect to: GET /github/pforret/bashew


3. SERVER ANALYZES REPOSITORY
   │
   ├─ RepositoryController@show()
   │   │
   │   ├─ Step 1: GitHostFactory creates appropriate host
   │   │   └─ GitHubRepositoryInvestigator
   │   │
   │   ├─ Step 2: Investigate repository
   │   │   ├─ GitHubApiClient.getRepository()
   │   │   │   └─ API Call: GET /repos/pforret/bashew
   │   │   │       Returns: stars, language, license, created_at, etc.
   │   │   │
   │   │   ├─ GitHubApiClient.getRepositoryFiles()
   │   │   │   └─ Check: composer.json, package.json, go.mod, Cargo.toml
   │   │   │
   │   │   ├─ GitHubApiClient.getMainLanguage()
   │   │   │   └─ Extract: main_language="Shell"
   │   │   │
   │   │   └─ Build RepositoryDTO
   │   │
   │   ├─ Step 3: Detect repository type
   │   │   ├─ RepositoryTypeDetector.detectType(RepositoryDTO)
   │   │   │   ├─ Check: hasComposerJson? → PHP/Composer
   │   │   │   ├─ Check: hasPackageJson? → NPM/JavaScript
   │   │   │   ├─ Check: hasGoMod? → Go
   │   │   │   ├─ Check: mainLanguage? → Use language
   │   │   │   └─ Return: RepositoryType
   │   │   │
   │   │   └─ Store in RepositoryDTO.detected_type
   │   │
   │   ├─ Step 4: Generate badge suggestions
   │   │   ├─ BadgeSuggester.suggestBadges(Repository)
   │   │   │   ├─ Get appropriate strategy based on type
   │   │   │   │   ├─ GitHubBadgeSuggester (always)
   │   │   │   │   ├─ PHPBadgeSuggester (if PHP detected)
   │   │   │   │   ├─ NPMBadgeSuggester (if JavaScript)
   │   │   │   │   └─ GoBadgeSuggester (if Go)
│   │   │   │
│   │   │   ├─ GitHub Badges Strategy:
│   │   │   │   ├─ Badge: GitHub Stars
│   │   │   │   │   └─ URL: https://img.shields.io/github/stars/pforret/bashew
│   │   │   │   │       MD: ![GitHub Repo stars](https://img.shields.io/github/stars/pforret/bashew)
│   │   │   │   │
│   │   │   │   ├─ Badge: Commit Activity (if recent commits)
│   │   │   │   │   └─ URL: https://img.shields.io/github/commit-activity/m/pforret/bashew
│   │   │   │   │
│   │   │   │   ├─ Badge: Last Commit
│   │   │   │   │   └─ URL: https://img.shields.io/github/last-commit/pforret/bashew
│   │   │   │   │
│   │   │   │   ├─ Badge: Top Language (if detected)
│   │   │   │   │   └─ URL: https://img.shields.io/github/languages/top/pforret/bashew
│   │   │   │   │
│   │   │   │   ├─ Badge: Contributors (if > 2)
│   │   │   │   │   └─ URL: https://img.shields.io/github/contributors/pforret/bashew
│   │   │   │   │
│   │   │   │   ├─ Badge: License
│   │   │   │   │   └─ URL: https://img.shields.io/github/license/pforret/bashew
│   │   │   │   │
│   │   │   │   └─ Badge: Actions Status (if workflows exist)
│   │   │   │       └─ URL: https://img.shields.io/github/actions/workflow/status/pforret/bashew/...
│   │   │   │
│   │   │   └─ Return: Collection<BadgeDTO>
│   │   │
│   │   ├─ Step 5: Save to database
│   │   │   ├─ Create/Update Repository record
│   │   │   │   └─ INSERT/UPDATE repositories table
│   │   │   │
│   │   │   └─ Create Badge records
│   │   │       └─ INSERT badges table (one per suggested badge)
│   │   │
│   │   └─ Step 6: Prepare Inertia response
│   │       ├─ repository: RepositoryDTO
│   │       ├─ badges: Collection<BadgeDTO>
│   │       ├─ categories: ["Popularity", "Activity", "Quality", ...]
│   │       └─ Share with frontend


4. FRONTEND DISPLAYS RESULTS
   │
   ├─ Repository.vue receives Inertia response
   │   ├─ Pass repository to RepositoryInfo.vue
   │   │   └─ Display: stars, language, contributors, etc.
   │   │
   │   ├─ Group badges by category
   │   │   └─ BadgeCategoryTabs.vue
   │   │
   │   └─ For each badge:
   │       └─ BadgeCard.vue
   │           ├─ Display badge name, category, reason
   │           ├─ Show markdown code
   │           ├─ Show live badge preview (via shields.io image)
   │           ├─ Copy button (useBadgeClipboard)
   │           │   └─ onClick: Copy markdown to clipboard
   │           │       └─ Show "Copied!" feedback
   │           │
   │           └─ Optional: Show edit or remove options


5. USER ACTIONS
   │
   ├─ Click Copy Button
   │   ├─ useBadgeClipboard.copy(markdown)
   │   │   └─ navigator.clipboard.writeText()
   │   │
   │   └─ Visual feedback: "Copied!" toast
   │
   ├─ Click Badge Card
   │   └─ Show detailed badge info (modal or expand)
   │
   └─ Click "Analyze Different Repo"
       └─ Back to Welcome page


Error Scenarios:
════════════════

1. Invalid URL
   ├─ RepositoryForm detects invalid format
   └─ Error: "Please enter a valid GitHub URL"

2. Repository Not Found
   ├─ GitHub API returns 404
   ├─ GitHubRepositoryInvestigator throws RepositoryNotFoundException
   ├─ RepositoryController catches exception
   └─ Response: 404 with error message

3. API Rate Limit Exceeded
   ├─ GitHub API returns 429
   ├─ GitHubApiClient throws ApiRateLimitException
   ├─ Could implement exponential backoff retry
   └─ Response: User-friendly error message

4. Network Error
   ├─ HTTP client throws exception
   ├─ RepositoryController catches
   └─ Response: "Unable to connect. Please try again."
```

This architecture diagram shows how all the new MVP features integrate with the existing authentication and settings infrastructure.
