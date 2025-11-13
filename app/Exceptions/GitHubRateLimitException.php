<?php

namespace App\Exceptions;

class GitHubRateLimitException extends \Exception
{
    protected $message = 'GitHub API rate limit exceeded. Please try again later.';
}
