<?php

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
