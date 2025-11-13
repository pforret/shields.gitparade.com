# GitParade Shields - Codebase Exploration Report

## Executive Summary
The GitParade Shields project is a Laravel 12 + Vue 3 + Inertia.js web application designed to suggest shields.io badges for Git repositories. The codebase has a complete authentication and user settings infrastructure in place, but the core badge suggestion feature (MVP) is not yet implemented.

---

## 1. WHAT CURRENTLY EXISTS

### 1.1 Authentication & Security (COMPLETE)
**Location**: `app/Http/Controllers/`, `app/Actions/Fortify/`, `resources/js/pages/auth/`

**Implemented Features**:
- User registration with email validation
- Login/logout with session management
- Password reset functionality
- Two-Factor Authentication (2FA) with QR codes and recovery codes
- Email verification
- Password confirmation
- Rate limiting on sensitive operations
- Hashed passwords with bcrypt

**Controllers**:
- `App\Http\Controllers\Settings\ProfileController` - Profile management
- `App\Http\Controllers\Settings\PasswordController` - Password changes
- `App\Http\Controllers\Settings\TwoFactorAuthenticationController` - 2FA setup

**Fortify Actions**:
- `CreateNewUser` - Validates and creates new users
- `ResetUserPassword` - Password reset logic
- `PasswordValidationRules` - Password validation rules

**Database Tables**:
- `users` - User profiles with email verification tracking
- `password_reset_tokens` - Password reset token storage
- `sessions` - Server-side session management

### 1.2 User Settings (COMPLETE)
**Location**: `resources/js/pages/settings/`, `routes/settings.php`

**Implemented Pages**:
- Profile Settings - Name, email update with email verification
- Password Change - Password update with validation
- Two-Factor Authentication - Setup, disable, recovery codes
- Appearance/Theme - Light/dark/system mode toggle

**Features**:
- Form validation with error display
- Settings persistence via database
- Type-safe route generation with Wayfinder

### 1.3 Frontend UI Components (COMPLETE)
**Location**: `resources/js/components/ui/`

**Available Components** (Reka UI - Vue port of Radix UI):
- Button, Input, Label - Form basics
- Card, CardContent, CardDescription, CardHeader, CardTitle, etc. - Containers
- Dialog, Sheet - Modals and overlays
- Alert, AlertTitle, AlertDescription - Notifications
- Badge, Avatar - User identity
- Breadcrumb - Navigation
- Dropdown Menu - Context menus
- Sidebar with collapsible navigation
- Pin Input - 2FA code entry
- Separator, Skeleton, Spinner, Tooltip
- Navigation Menu, Checkbox, Collapsible

**App Layout Components**:
- `AppLayout.vue` - Main authenticated layout with breadcrumbs
- `AppShell.vue` - Shell wrapper
- `AppSidebar.vue` - Collapsible sidebar navigation
- `AppHeader.vue` - Top navigation header
- `NavMain.vue`, `NavUser.vue`, `NavFooter.vue` - Navigation segments
- `SettingsLayout` - Settings page wrapper

### 1.4 Frontend Framework & Build Setup (COMPLETE)
**Location**: `vite.config.ts`, `package.json`, `resources/js/app.ts`

**Tech Stack**:
- Vue 3 with Composition API
- TypeScript for type safety
- Inertia.js for Laravel-Vue bridge
- Tailwind CSS v4 for styling
- Vite 7 for fast builds
- ESLint + Prettier for code quality
- Wayfinder for type-safe route generation

**Build Scripts**:
- `npm run dev` - Development server
- `npm run build` - Production build
- `npm run build:ssr` - Build with SSR
- `npm run lint` - Fix linting issues
- `npm run format` - Format code with Prettier

### 1.5 Composables & Utilities (PARTIAL)
**Location**: `resources/js/composables/`

**Implemented Composables**:
- `useAppearance()` - Theme/appearance management (light/dark/system)
- `useInitials()` - Generate user initials from name
- `useTwoFactorAuth()` - 2FA setup and management

**Missing Composables for MVP**:
- HTTP client setup for API calls to Git hosts
- Repository metadata parsing
- Badge suggestion logic

### 1.6 Database (MINIMAL)
**Location**: `database/migrations/`

**Existing Tables**:
- `users` - User accounts with 2FA columns
- `password_reset_tokens` - Password reset tokens
- `sessions` - Session storage
- `jobs` - Queue jobs table
- `cache` - Cache table

**Missing Tables for MVP**:
- `repositories` - Store repository metadata
- `badges` - Store suggested badges for each repo
- `badge_history` - Track badge suggestions over time

### 1.7 Testing Infrastructure (COMPLETE)
**Location**: `tests/Feature/`, `tests/Unit/`

**Test Framework**: Pest PHP (not PHPUnit)
**Existing Tests**:
- `Feature/Auth/*` - Registration, login, 2FA, email verification, password reset
- `Feature/Settings/*` - Profile update, password change, 2FA setup
- Uses in-memory SQLite database for tests
- Proper test setup with factories and seeders

---

## 2. WHAT'S MISSING FOR THE MVP

Based on the README.md requirements, the following must be built:

### 2.1 URL Input Functionality (Homepage)
**What's Missing**:
- Form on Welcome page to accept repository URLs
- URL validation and parsing (GitHub URLs, GitLab URLs, etc.)
- Redirect logic to `/github/USER/REPO` or `/gitlab/GROUP/PROJECT` etc.
- Support for multiple Git host types

**What Exists**:
- Welcome page layout (`resources/js/pages/Welcome.vue`)
- Form components (Input, Button, etc.)
- Inertia.js routing system

**To Build**:
- Controller: `RepositoryController` with `showForm()` and `resolveUrl()` methods
- Route: `POST /repositories/resolve` to handle URL submission
- Front-end: Form component with URL input and validation
- URL Parser utility class

### 2.2 Repository Type Detection
**What's Missing**:
- Detection logic for: PHP (composer.json), NPM (package.json), Go (go.mod), etc.
- Repository metadata investigation (main language, commits, contributors, etc.)
- File detection from repository content
- Git host API integration to fetch repository metadata

**What Exists**:
- HTTP client setup (Laravel's `Illuminate\Http\Client\Factory`)
- Basic infrastructure for API calls

**To Build**:
- `App\Services\RepositoryTypeDetector` service class
- `App\Services\GitHostFactory` for different Git host implementations
- `App\Contracts\GitHostInterface` for abstraction
- Implementations: `GitHubHost`, `GitLabHost`, `GiteaHost`, `BitbucketHost`
- `App\Models\Repository` model to store repo metadata

### 2.3 Repository Metadata Investigation
**What's Missing**:
- API clients for:
  - GitHub API (v3 REST + GraphQL)
  - GitLab API
  - Gitea API
  - Bitbucket API
- Fetch: stars, contributors, last commit, languages, actions workflows, license
- File detection: composer.json, package.json, go.mod, Cargo.toml, etc.

**To Build**:
- `App\Services\GitHub\GitHubApiClient` - GitHub API wrapper
- `App\Services\GitHub\GitHubRepositoryInvestigator` - Investigate GitHub repos
- Similar classes for GitLab, Gitea, Bitbucket
- Environment variables for API tokens (add to .env.example):
  - `GITHUB_API_TOKEN`
  - `GITLAB_API_TOKEN`
  - `GITEA_API_TOKEN`
  - `BITBUCKET_API_TOKEN`

### 2.4 Badge Suggestion Generation
**What's Missing**:
- Badge suggestion logic based on:
  - Repository type (GitHub, GitLab, etc.)
  - Main language (PHP, JavaScript, Go, etc.)
  - Presence of specific files (composer.json, package.json, etc.)
- Badge URL generation from shields.io
- Display of suggested badges with copy-to-clipboard functionality
- Markdown generation for different formats

**What Exists**:
- UI components for displaying content
- Button components with actions

**To Build**:
- `App\Services\BadgeSuggester` service class
- `App\Services\BadgeSuggestion\GitHubBadgeSuggester`
- `App\Services\BadgeSuggestion\PHPBadgeSuggester`
- `App\Services\BadgeSuggestion\NPMBadgeSuggester`
- `App\Services\BadgeSuggestion\GoBadgeSuggester`
- `App\Models\Badge` model
- `App\DTOs\BadgeDTO` data transfer object

### 2.5 Routes for Badge Generation
**What's Missing**:
- `GET /{host}/{owner}/{repo}` - Show badge suggestions page
- The current routes only have: `/`, `/dashboard`, `/settings/*`, auth routes

**Existing Routes** (`routes/web.php`):
```php
Route::get('/', function () { ... })->name('home');
Route::get('dashboard', function () { ... })->middleware(['auth', 'verified'])->name('dashboard');
require __DIR__.'/settings.php';
```

**To Build**:
- Route: `GET /{gitHost}/{owner}/{repo}` → `RepositoryBadgesController@show`
- Route: `POST /api/repositories/analyze` → API endpoint for investigation

---

## 3. EXISTING CONTROLLERS & EXTENSIBILITY

### 3.1 Base Controller
**Location**: `app/Http/Controllers/Controller.php`
- Empty base class ready for extension
- Can add shared methods here for repository operations

### 3.2 Settings Controllers Pattern
**Files**:
- `app/Http/Controllers/Settings/ProfileController.php`
- `app/Http/Controllers/Settings/Settings/PasswordController.php`
- `app/Http/Controllers/Settings/Settings/TwoFactorAuthenticationController.php`

**Pattern Used**:
- Each controller handles a specific feature area
- Uses FormRequest classes for validation
- Returns Inertia responses
- Follows REST conventions

**Can Extend With**:
- `app/Http/Controllers/RepositoryController.php` - Handle repository operations
- `app/Http/Controllers/API/RepositoryApiController.php` - API endpoints

### 3.3 Request Classes Pattern
**Location**: `app/Http/Requests/Settings/`

**Existing Classes**:
- `ProfileUpdateRequest` - Validates profile updates
- `TwoFactorAuthenticationRequest` - Validates 2FA setup

**For MVP, Create**:
- `StoreRepositoryRequest` - Validate repository URL submission
- `AnalyzeRepositoryRequest` - Validate repository analysis requests

---

## 4. DATABASE MODELS & MIGRATIONS

### 4.1 Existing Model
**Location**: `app/Models/User.php`

**Features**:
- Uses HasFactory for testing
- Implements TwoFactorAuthenticatable
- Proper attribute casting
- Hidden attributes for sensitive data

### 4.2 Models to Create for MVP

**1. Repository Model**
```php
// app/Models/Repository.php
- id: bigint PK
- git_host: string (github, gitlab, gitea, bitbucket)
- owner: string
- name: string
- url: string (canonical repo URL)
- description: string (nullable)
- main_language: string (nullable)
- stars: integer (nullable)
- contributors_count: integer (nullable)
- last_commit_date: timestamp (nullable)
- has_license: boolean
- license_type: string (nullable)
- has_actions: boolean (GitHub workflows)
- detected_type: string (nullable) - php, javascript, go, python, etc.
- composer_json: boolean (has composer.json)
- package_json: boolean (has package.json)
- go_mod: boolean (has go.mod)
- cargo_toml: boolean (has Cargo.toml)
- created_at: timestamp
- updated_at: timestamp
- cached_until: timestamp (for API response caching)
```

**2. Badge Model**
```php
// app/Models/Badge.php
- id: bigint PK
- repository_id: bigint FK
- badge_name: string (e.g., "GitHub Stars")
- badge_category: string (e.g., "popularity", "activity", "quality")
- markdown: text (full markdown with shields.io URL)
- shields_io_url: string
- reason: text (why this badge is suggested)
- created_at: timestamp
```

### 4.3 Migrations to Create
- `create_repositories_table.php`
- `create_badges_table.php`

---

## 5. SERVICES & API INTEGRATION

### 5.1 HTTP Client Setup
**Already Available in Laravel**:
```php
use Illuminate\Support\Facades\Http;

Http::get('https://api.github.com/repos/user/repo');
Http::withToken($token)->get(...);
```

**To Create**:
```
app/Services/
├── GitHosts/
│   ├── Contracts/
│   │   └── GitHostInterface.php
│   ├── GitHub/
│   │   ├── GitHubApiClient.php
│   │   └── GitHubRepositoryInvestigator.php
│   ├── GitLab/
│   │   ├── GitLabApiClient.php
│   │   └── GitLabRepositoryInvestigator.php
│   ├── Gitea/
│   │   └── ...
│   └── Bitbucket/
│       └── ...
├── RepositoryTypeDetector.php
├── BadgeSuggester.php
└── GitHostFactory.php
```

### 5.2 Environment Variables Needed
**Add to `.env.example`**:
```env
GITHUB_API_TOKEN=
GITLAB_API_TOKEN=
GITEA_API_TOKEN=
BITBUCKET_API_TOKEN=
SHIELDS_IO_BASE_URL=https://img.shields.io

# Rate limiting
GITHUB_API_RATE_LIMIT_PER_HOUR=60
```

---

## 6. FRONTEND PAGES & COMPONENTS TO BUILD

### 6.1 New Pages
```
resources/js/pages/
├── Repository.vue - Show repository details and suggested badges
└── RepositoryAnalyzing.vue - Loading state while analyzing repo
```

### 6.2 New Components
```
resources/js/components/
├── RepositoryForm.vue - URL input form for homepage
├── RepositoryBadges.vue - Display suggested badges
├── BadgeCard.vue - Individual badge card
├── BadgeCopyButton.vue - Copy markdown to clipboard
├── RepositoryInfo.vue - Display repo metadata
└── BadgeCategoryTabs.vue - Tab badges by category
```

### 6.3 New Composables
```
resources/js/composables/
├── useRepositoryAnalysis.ts - Handle repo analysis state
├── useGitHostDetection.ts - Detect Git host from URL
└── useBadgeClipboard.ts - Copy badges to clipboard
```

---

## 7. TESTING STRUCTURE

### 7.1 Existing Test Infrastructure
- Pest PHP framework (not PHPUnit)
- Feature and Unit test directories
- In-memory SQLite for testing
- Factories and seeders available

### 7.2 Tests to Create
```
tests/Feature/
├── Repository/
│   ├── AnalyzeRepositoryTest.php
│   ├── ResolveUrlTest.php
│   └── BadgeSuggestionTest.php
└── Integration/
    ├── GitHub/
    │   └── GitHubApiClientTest.php
    ├── GitLab/
    │   └── ...
    └── ...

tests/Unit/
├── Services/
│   ├── RepositoryTypeDetectorTest.php
│   └── BadgeSuggesterTest.php
└── DTOs/
    └── BadgeDTOTest.php
```

---

## 8. CONFIGURATION

### 8.1 Existing Configuration Files
**Location**: `config/`

**Key Files**:
- `app.php` - Application configuration
- `auth.php` - Authentication configuration
- `services.php` - Third-party services (can add Git hosts here)
- `fortify.php` - Fortify authentication settings

### 8.2 New Configuration File
**Create**: `config/git-hosts.php`
```php
return [
    'github' => [
        'api_url' => 'https://api.github.com',
        'token' => env('GITHUB_API_TOKEN'),
        'rate_limit' => env('GITHUB_API_RATE_LIMIT_PER_HOUR', 60),
    ],
    'gitlab' => [
        'api_url' => env('GITLAB_API_URL', 'https://gitlab.com/api/v4'),
        'token' => env('GITLAB_API_TOKEN'),
    ],
    // ... other hosts
];
```

---

## 9. DEPLOYMENT NOTES

### 9.1 Environment Variables
The `.env.example` already includes:
- `APP_NAME`, `APP_ENV`, `APP_KEY`
- Database configuration (SQLite default)
- Session, cache, queue (all using database)
- Mail configuration

**Additional Variables Needed**:
- Git host API tokens
- Shields.io configuration if needed

### 9.2 Database Migrations
The application uses Laravel migrations. To deploy:
```bash
php artisan migrate
```

---

## 10. ARCHITECTURE RECOMMENDATIONS

### 10.1 File Structure Summary
```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Controller.php (base)
│   │   ├── Settings/ (existing)
│   │   └── RepositoryController.php (NEW)
│   ├── Middleware/ (existing)
│   └── Requests/
│       └── Settings/ (existing)
│       └── StoreRepositoryRequest.php (NEW)
├── Models/
│   ├── User.php (existing)
│   ├── Repository.php (NEW)
│   └── Badge.php (NEW)
├── Services/ (NEW DIRECTORY)
│   ├── GitHosts/
│   ├── RepositoryTypeDetector.php
│   └── BadgeSuggester.php
├── DTOs/ (NEW DIRECTORY)
│   ├── RepositoryDTO.php
│   └── BadgeDTO.php
├── Actions/ (existing, Fortify auth)
└── Providers/ (existing)

database/
├── migrations/ (existing)
├── factories/ (existing)
└── seeders/ (existing)

resources/js/
├── pages/
│   ├── Welcome.vue (modify for URL input)
│   ├── Repository.vue (NEW)
│   └── ...existing pages...
├── components/
│   ├── RepositoryForm.vue (NEW)
│   ├── RepositoryBadges.vue (NEW)
│   └── ...existing components...
├── composables/ (existing, add more)
├── routes/ (auto-generated by Wayfinder)
└── actions/ (auto-generated by Wayfinder)

config/
├── ...existing configs...
└── git-hosts.php (NEW)

routes/
├── web.php (add repository routes)
└── ...existing routes...
```

### 10.2 Request/Response Flow

1. **User enters repository URL** on Welcome page
2. **Form submits to `POST /repositories/resolve`**
   - Validates URL format
   - Detects Git host (GitHub, GitLab, etc.)
   - Redirects to `GET /{gitHost}/{owner}/{repo}`
   
3. **Repository page loads**
   - Server calls `RepositoryController@show`
   - Controller analyzes repository (calls appropriate GitHost service)
   - Controller generates badge suggestions (BadgeSuggester service)
   - Returns Inertia response with repository data and badge suggestions
   
4. **Frontend displays**
   - Repository information
   - Suggested badges in cards
   - Copy-to-clipboard for markdown
   - Category tabs for organization

### 10.3 Error Handling
- Invalid URLs → Form validation errors
- Repository not found → 404 page
- API rate limiting → Retry with exponential backoff
- API errors → User-friendly error messages

---

## SUMMARY: MVP CHECKLIST

### Backend (Laravel)
- [ ] Create `Repository` and `Badge` models
- [ ] Create migrations for repositories and badges tables
- [ ] Create `RepositoryController`
- [ ] Create form request classes for validation
- [ ] Create `GitHostInterface` contract
- [ ] Implement GitHub service (GitHubApiClient, GitHubRepositoryInvestigator)
- [ ] Implement GitLab service (optional for MVP)
- [ ] Create `RepositoryTypeDetector` service
- [ ] Create `BadgeSuggester` service with strategies for PHP, NPM, Go, etc.
- [ ] Add routes for repository handling
- [ ] Add environment variables and git-hosts config
- [ ] Write tests for all services

### Frontend (Vue)
- [ ] Add URL input form to Welcome page
- [ ] Create `RepositoryForm` component
- [ ] Create `Repository` page component
- [ ] Create `RepositoryBadges` component
- [ ] Create badge card components
- [ ] Add copy-to-clipboard functionality
- [ ] Create loading state during analysis
- [ ] Add error handling UI
- [ ] Create composables for repository analysis state

### Testing
- [ ] Unit tests for services
- [ ] Feature tests for routes
- [ ] Integration tests with GitHub API (mock)
- [ ] Frontend component tests

This comprehensive breakdown shows that the MVP requires significant backend work to implement Git host API integration and badge suggestion logic, with moderate frontend work for the UI presentation.
