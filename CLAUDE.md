# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

GitParade Shields is a web application that generates shields.io badge suggestions for Git repositories. Users can enter a repository URL (GitHub, GitLab, etc.) and receive customized badge recommendations based on the repository type and characteristics.

**Tech Stack:**
- Backend: Laravel 12 (PHP 8.2+)
- Frontend: Vue 3 + TypeScript with Inertia.js
- Styling: Tailwind CSS v4
- UI Components: Reka UI (Vue port of Radix UI)
- Build Tool: Vite 7
- Testing: Pest PHP
- Authentication: Laravel Fortify with 2FA support

## Development Setup

### Initial Setup
```bash
composer setup
```
This runs: `composer install`, copies `.env.example` to `.env`, generates app key, runs migrations, installs npm packages, and builds assets.

### Development Server
```bash
composer dev
```
Runs four concurrent processes:
- Laravel development server (`php artisan serve`)
- Queue worker (`php artisan queue:listen`)
- Log viewer (`php artisan pail`)
- Vite dev server (`npm run dev`)

### Alternative: Development with SSR
```bash
composer dev:ssr
```
Runs the same as `composer dev` but with Inertia SSR support enabled.

## Common Commands

### Backend
```bash
# Run all tests
composer test
# or
php artisan test

# Run specific test file
php artisan test tests/Feature/SomeTest.php

# Code formatting (Laravel Pint)
./vendor/bin/pint

# Database migrations
php artisan migrate
php artisan migrate:fresh --seed

# Generate model with migration, factory, and controller
php artisan make:model ModelName -mfc

# Clear caches
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

### Frontend
```bash
# Development
npm run dev

# Production build
npm run build

# Production build with SSR
npm run build:ssr

# Code formatting
npm run format
npm run format:check

# Linting
npm run lint
```

## Architecture

### Backend Structure

**Routes:**
- `routes/web.php` - Main application routes (Welcome, Dashboard)
- `routes/settings.php` - User settings routes (Profile, Password, 2FA, Appearance)
- Laravel Fortify handles authentication routes automatically

**Key Directories:**
- `app/Http/Controllers/Settings/` - Settings-related controllers
- `app/Http/Middleware/HandleInertiaRequests.php` - Shares global data with Inertia
- `app/Http/Middleware/HandleAppearance.php` - Manages theme/appearance preferences
- `app/Actions/Fortify/` - Custom Fortify authentication actions

### Frontend Structure

**Inertia Pages (resources/js/pages/):**
- `Welcome.vue` - Homepage
- `Dashboard.vue` - Authenticated dashboard
- `auth/*` - Authentication pages (Login, Register, ForgotPassword, etc.)
- `settings/*` - User settings pages (Profile, Password, TwoFactor, Appearance)

**Layouts (resources/js/layouts/):**
- `AppLayout.vue` - Main authenticated layout wrapper
- `AuthLayout.vue` - Authentication pages layout wrapper
- `app/AppSidebarLayout.vue` - Layout with collapsible sidebar
- `app/AppHeaderLayout.vue` - Layout with header navigation
- `auth/AuthSplitLayout.vue` - Split screen auth layout
- `auth/AuthCardLayout.vue` - Centered card auth layout
- `settings/Layout.vue` - Settings pages layout with navigation

**UI Components (resources/js/components/ui/):**
- Built with Reka UI (Vue version of Radix UI)
- Components are organized by type: `button/`, `dialog/`, `input/`, `sidebar/`, etc.
- Each component has an `index.ts` that exports all related components

**Laravel Wayfinder Integration:**
- Wayfinder generates type-safe route helpers for the frontend
- Route definitions in `resources/js/routes/` mirror backend routes
- Actions in `resources/js/actions/` provide typed form handlers
- Use the generated route helpers in Vue components for type-safe routing

**Composables (resources/js/composables/):**
- `useAppearance.ts` - Theme/appearance management
- `useTwoFactorAuth.ts` - 2FA setup and management
- `useInitials.ts` - Generate user initials from name

### Database

- Default connection: SQLite (configurable in `.env`)
- Migrations in `database/migrations/`
- Factories in `database/factories/`
- Seeders in `database/seeders/`

### Testing

- Uses Pest PHP (not PHPUnit syntax)
- Test suites: `tests/Feature/` and `tests/Unit/`
- Configuration in `phpunit.xml` and `tests/Pest.php`
- Tests use in-memory SQLite database

## Key Application Features

### Badge Generation
The core feature analyzes repository metadata to suggest appropriate shields.io badges:

**GitHub Repositories:**
- Stars, commit activity, last commit, top language, contributors, license
- GitHub Actions workflow status badges

**PHP Repositories** (when `composer.json` exists):
- Packagist downloads, stars, version

**NPM/JavaScript Repositories** (when `package.json` exists):
- NPM version, JSR version badges

### Authentication & Security
- Laravel Fortify provides authentication scaffolding
- Two-factor authentication (2FA) with QR codes and recovery codes
- Email verification
- Password reset
- Session management

### User Settings
- Profile management
- Password change
- Two-factor authentication setup/disable
- Appearance/theme preferences

## Configuration Notes

- Application uses database for sessions, cache, and queue (see `.env.example`)
- Vite configuration in `vite.config.ts` includes Wayfinder plugin for route generation
- TypeScript configuration in `tsconfig.json`
- ESLint configuration in `eslint.config.js`
- Prettier configuration in `.prettierrc`

## Development Notes

- The frontend uses TypeScript exclusively (`resources/js/**/*.ts`)
- Vue components use Composition API (not Options API)
- Inertia.js bridges Laravel and Vue without building an API
- Forms use Inertia's form helper for validation and error handling
- UI components are pre-built using the shadcn/ui pattern adapted for Vue (Reka UI)