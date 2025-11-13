<?php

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
