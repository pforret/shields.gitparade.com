<?php

namespace App\Exceptions;

class RepositoryNotFoundException extends \Exception
{
    protected $message = 'Repository not found';
}
