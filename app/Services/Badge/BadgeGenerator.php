<?php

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
